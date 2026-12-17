<?php

use App\Enums\CertificateType;
use App\Enums\Gender;
use App\Enums\HostelType;
use App\Enums\SettingScope;
use App\Models\Guardian;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use App\Models\Invoice;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Notifications\LearningUpdate;
use App\Notifications\StudentAbsentNotification;
use App\Services\Analytics\AnalyticsTexts;
use App\Services\Hr\LeaveService;
use App\Services\Import\ImportColumn;
use App\Services\Import\SpreadsheetReader;
use App\Services\Localization\Text;
use App\Services\Operations\HostelService;
use App\Services\Records\CertificateService;
use App\Services\Settings\SettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Finder\Finder;

function speaks(User $user, string $locale): User
{
    app(SettingsService::class)->put(SettingScope::User, $user->id, ['localization.locale' => $locale]);

    return $user;
}

function schoolSpeaks(int $schoolId, string $locale): void
{
    app(SettingsService::class)->put(SettingScope::School, $schoolId, ['localization.locale' => $locale]);
}

test('each recipient gets a notice in their own language, not the sender\'s', function () {
    withTranslations([
        'ar' => ['New quiz: {title}' => 'اختبار جديد: {title}', 'Closes {date}' => 'يغلق {date}'],
        'fr' => ['New quiz: {title}' => 'Nouveau quiz : {title}', 'Closes {date}' => 'Se termine le {date}'],
        'de' => ['New quiz: {title}' => 'Neues Quiz: {title}'],
    ]);
    $school = School::factory()->create();
    [$arabic, $french, $undecided] = User::factory()->for($school)->count(3)->create()->all();
    speaks($arabic, 'ar');
    speaks($french, 'fr');
    app()->setLocale('de'); // the teacher who publishes it

    Notification::send([$arabic, $french, $undecided], new LearningUpdate('quiz', Text::mark('New quiz: {title}'), Text::mark('Closes {date}'), '/x', [
        'title' => 'Atoms', 'date' => CarbonImmutable::parse('2026-07-04 10:00'),
    ]));

    expect($arabic->notifications()->sole()->data['title'])->toBe('اختبار جديد: Atoms')
        ->and($french->notifications()->sole()->data)->toMatchArray(['title' => 'Nouveau quiz : Atoms'])
        ->and($french->notifications()->sole()->data['body'])->toContain('juil')
        ->and($undecided->notifications()->sole()->data['title'])->toBe('New quiz: Atoms')
        ->and(app()->getLocale())->toBe('de');

    schoolSpeaks($school->id, 'fr');
    expect($undecided->preferredLocale())->toBe('fr');
});

test('a notice queued by the release before this one still loads', function () {
    // Four properties and finished texts: what that release put on the queue.
    $old = unserialize('O:32:"App\Notifications\LearningUpdate":4:{s:4:"kind";s:4:"quiz";s:5:"title";s:15:"New quiz: Atoms";s:4:"body";s:8:"Open now";s:3:"url";s:2:"/x";}');

    expect($old->toArray(new User))->toBe(['kind' => 'quiz', 'title' => 'New quiz: Atoms', 'body' => 'Open now', 'url' => '/x']);
});

test('a guardian\'s emails use their account, their record, then the school', function () {
    withTranslations([
        'ar' => ['{name} was absent today' => 'غاب {name} اليوم'],
        'fr' => ['{name} was absent today' => '{name} était absent aujourd’hui'],
        'de' => ['{name} was absent today' => '{name} fehlte heute'],
    ]);
    $guardian = Guardian::factory()->create(['locale' => null, 'user_id' => null]);
    schoolSpeaks($guardian->school_id, 'de');
    expect($guardian->preferredLocale())->toBe('de');

    $guardian->update(['locale' => 'fr']);
    expect($guardian->preferredLocale())->toBe('fr');

    $guardian->update(['user_id' => speaks(User::factory()->create(['school_id' => $guardian->school_id]), 'ar')->id]);
    expect($guardian->fresh()->preferredLocale())->toBe('ar');

    $student = Student::factory()->create(['school_id' => $guardian->school_id, 'first_name' => 'Aisha']);
    app()->setLocale('ar');
    expect((new StudentAbsentNotification($student, CarbonImmutable::today()))->toMail($guardian)->subject)->toBe('غاب Aisha اليوم');
});

test('the guardian form saves a language, and only a real one', function () {
    withTranslations(['fr' => []]);
    $school = School::factory()->create();
    $admin = userWithPermissions(['guardians.view', 'guardians.create', 'guardians.edit'], $school);
    $data = ['first_name' => 'Imran', 'last_name' => 'Khan', 'phone' => '+92 300 1234567'];

    $this->actingAs($admin)->post(route('people.guardians.store'), [...$data, 'locale' => 'fr'])->assertSessionHasNoErrors();
    expect(Guardian::query()->withoutGlobalScopes()->sole()->locale)->toBe('fr');

    $this->actingAs($admin)->post(route('people.guardians.store'), [...$data, 'locale' => 'xx'])->assertSessionHasErrors('locale');
});

test('Laravel\'s password email is translated', function () {
    withTranslations(['fr' => ['Reset your password' => 'Réinitialisation du mot de passe']]);
    app()->setLocale('fr');

    expect((new ResetPassword('token'))->toMail(User::factory()->create())->subject)->toBe('Réinitialisation du mot de passe');
});

test('validation messages and field names are translated', function () {
    withTranslations(['fr' => ['The :attribute field is required.' => 'Le champ :attribute est obligatoire.']]);
    app()->setLocale('fr');

    expect(Validator::make([], ['first_name' => 'required'])->errors()->first())->toBe('Le champ first name est obligatoire.');
});

test('labels, settings and built-in roles are translated; a school\'s own role is not', function () {
    withTranslations(['fr' => ['Female' => 'Féminin', 'Teacher' => 'Enseignant', 'Time zone' => 'Fuseau horaire', 'Dark' => 'Sombre']]);
    app()->setLocale('fr');
    $settings = app(SettingsService::class);

    expect(Gender::Female->label())->toBe('Féminin')
        ->and(collect($settings->fieldsFor('localization', SettingScope::Global, 0))->firstWhere('name', 'timezone')['label'])->toBe('Fuseau horaire')
        ->and(collect($settings->fieldsFor('branding', SettingScope::Global, 0))->firstWhere('name', 'default_theme')['options']['dark'])->toBe('Sombre')
        ->and((new Role(['name' => 'Teacher', 'is_system' => true]))->displayName())->toBe('Enseignant')
        ->and((new Role(['name' => 'Teacher', 'is_system' => false]))->displayName())->toBe('Teacher');
});

test('an import accepts headings and choices in English and in the user\'s language', function () {
    withTranslations(['ar' => ['First name' => 'الاسم الأول', 'Gender' => 'الجنس', 'Teaching' => 'تدريس', 'Male' => 'ذكر', 'Female' => 'أنثى', 'Yes' => 'نعم', 'No' => 'لا']]);
    app()->setLocale('ar');
    $columns = [
        new ImportColumn('first_name', 'First name', required: true),
        new ImportColumn('gender', 'Gender', type: ImportColumn::CHOICE, choices: ['male' => Gender::Male->label(), 'female' => Gender::Female->label()]),
        new ImportColumn('is_teaching', 'Teaching', type: ImportColumn::BOOLEAN),
    ];
    $read = function (string $csv) use ($columns): array {
        $path = (string) tempnam(sys_get_temp_dir(), 'import');
        File::put($path, $csv);

        return array_column(app(SpreadsheetReader::class)->read($path, 'csv', $columns), 'values');
    };
    $expected = ['first_name' => 'سارة', 'gender' => 'female', 'is_teaching' => '0'];

    expect($read("الاسم الأول *,الجنس,تدريس\nسارة,أنثى,لا\n")[0])->toBe($expected)
        ->and($read("First name,Gender,Teaching\nسارة,Female,No\n")[0])->toBe($expected)
        // An unknown word is passed on to be rejected, never taken for the first choice.
        ->and($read("الاسم الأول,الجنس\nسارة,شيء\n")[0]['gender'])->toBe('شيء')
        ->and(fn () => $read("اسم,جنس\nسارة,أنثى\n"))->toThrow(ValidationException::class);
});

test('hostel fees are not billed twice when the school changes its language', function () {
    withTranslations(['fr' => ['Hostel fee, {hostel}, {month}' => 'Frais d’internat, {hostel}, {month}']]);
    $setup = academicSchool();
    $actor = userWithPermissions(['students.view'], $setup['school']);
    $this->actingAs($actor);
    $hostel = Hostel::query()->create(['school_id' => $setup['school']->id, 'name' => 'Iqbal', 'type' => HostelType::Boys, 'monthly_fee' => 12000, 'is_active' => true]);
    $room = HostelRoom::query()->create(['school_id' => $setup['school']->id, 'hostel_id' => $hostel->id, 'name' => '1', 'capacity' => 2]);
    $student = Student::factory()->create(['school_id' => $setup['school']->id, 'gender' => Gender::Male]);
    app(HostelService::class)->allocate($room, $student, null, $actor);
    $month = CarbonImmutable::parse('2026-07-01');

    expect(app(HostelService::class)->billMonth($hostel, $month, $actor))->toBe(['created' => 1, 'skipped' => 0]);
    schoolSpeaks($setup['school']->id, 'fr');
    expect(app(HostelService::class)->billMonth($hostel, $month, $actor))->toBe(['created' => 0, 'skipped' => 1])
        ->and(app(HostelService::class)->billMonth($hostel, $month->addMonth(), $actor))->toBe(['created' => 1, 'skipped' => 0])
        ->and(Invoice::query()->latest('id')->value('title'))->toBe('Frais d’internat, Iqbal, août 2026')
        ->and(HostelAllocation::query()->count())->toBe(1);
});

test('texts stored for a school are in its language, whoever is signed in', function () {
    withTranslations(['fr' => ['Annual leave' => 'Congé annuel', 'Bonafide Certificate' => 'Certificat de scolarité'], 'de' => ['Annual leave' => 'Jahresurlaub']]);
    $setup = academicSchool();
    schoolSpeaks($setup['school']->id, 'fr');
    $this->actingAs($actor = userWithPermissions([], $setup['school']));
    app()->setLocale('de');

    app(LeaveService::class)->ensureTypes($setup['school']->id);
    $certificate = app(CertificateService::class)->draft(Student::factory()->create(['school_id' => $setup['school']->id]), CertificateType::Bonafide, $actor);

    expect(LeaveType::query()->orderBy('id')->value('name'))->toBe('Congé annuel')
        ->and($certificate->title)->toBe('Certificat de scolarité')
        ->and($certificate->body)->toStartWith('This is to certify that'); // not translated yet: whole sentences in English
});

test('analytics codes become sentences in the reader\'s language', function () {
    withTranslations(['fr' => ['Attendance below {percent}%' => 'Présence inférieure à {percent} %']]);
    $reasons = [['code' => 'low_attendance', 'value' => 75.0], ['code' => 'recent_absences', 'value' => 1], 'A sentence from an older service'];

    expect(AnalyticsTexts::reasons($reasons))->toBe(['Attendance below 75%', '1 absence in the last two weeks', 'A sentence from an older service'])
        ->and(AnalyticsTexts::weekday(1))->toBe('Mon')
        ->and(AnalyticsTexts::agingBucket('not_due'))->toBe('Not yet due');

    app()->setLocale('fr');
    expect(AnalyticsTexts::reasons($reasons)[0])->toBe('Présence inférieure à 75 %')
        ->and(AnalyticsTexts::weekday(1))->toBe('lun.');
});

test('error pages are in the visitor\'s language and direction', function () {
    withTranslations(['ar' => ['Not Found' => 'غير موجود']]);

    $this->get('/no-such-page', ['Accept-Language' => 'ar'])
        ->assertNotFound()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('غير موجود');

    $this->withUnencryptedCookie('locale', 'ar')->get('/no-such-page', ['Accept-Language' => 'en'])->assertSee('lang="ar"', false);
});

test('every form field has a name for validation messages', function () {
    $named = (require base_path('lang/en/validation.php'))['attributes'];
    $missing = [];

    foreach (Finder::create()->files()->name('*Request.php')->in(app_path('Http/Requests')) as $file) {
        preg_match_all("/'([a-z_.*]+)' => \[\s*(?:'(?:required|nullable|sometimes|string|array|integer|boolean|date|file)|Rule::)/", $file->getContents(), $matches);

        foreach (array_diff($matches[1], array_keys($named)) as $field) {
            $missing[$field] = $file->getFilename();
        }
    }

    expect(Arr::except($missing, ['attachments.*', 'files.*']))->toBe([]);
});

test('texts use {name} placeholders, not the older :name', function () {
    $old = [];

    foreach (Finder::create()->files()->name('*.php')->in(app_path()) as $file) {
        preg_match_all("/\b__\(\s*'((?:[^'\\\\]|\\\\.)*(?<![\w:]):[a-z](?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $matches);
        $old = [...$old, ...$matches[1]];
    }

    expect($old)->toBe([]);
});
