<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Models\User;
use App\Services\Tenancy\CurrentSchool;
use App\Services\Tenancy\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

class ResolveCurrentSchool
{
    public const string SESSION_KEY = 'current_school_id';

    public function __construct(
        private CurrentSchool $currentSchool,
        private Tenancy $tenancy,
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // A platform console account is never a tenant user.
        if ($user instanceof User) {
            $school = match (true) {
                ! $user->isPlatformUser() => $this->memberSchool($request, $user),
                $this->tenancy->isSingle() => $this->tenancy->institute(),
                default => $this->switchedSchool($request),
            };

            $this->currentSchool->set($school);
            Context::add('school_id', $school?->id);
        }

        return $next($request);
    }

    /**
     * School users work in their home school, or in another school they belong to once it is
     * selected in their session (the switcher for this comes in a later phase).
     */
    private function memberSchool(Request $request, User $user): ?School
    {
        $selected = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

        if (is_int($selected) && $selected !== $user->school_id && $user->worksAt($selected)) {
            $school = School::query()->active()->find($selected);

            if ($school !== null) {
                return $school;
            }
        }

        return $user->school;
    }

    /**
     * Platform users may pick a school to work in; the selection lives in their session.
     */
    private function switchedSchool(Request $request): ?School
    {
        if (! $request->hasSession()) {
            return null;
        }

        $schoolId = $request->session()->get(self::SESSION_KEY);

        if (! is_int($schoolId) || ! $request->user()->hasPermission('schools.view')) {
            return null;
        }

        return School::query()->find($schoolId);
    }
}
