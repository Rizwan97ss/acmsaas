"""Self-contained, interactive HTML reports built with Plotly for download.

Titles and labels are HTML-escaped; Plotly renders data values as text, never as markup.
"""

import html

import plotly.graph_objects as go
from plotly.io import to_html

from app.schemas import ReportRequest
from app.services import attendance, finance

COLORS = {"primary": "#4f46e5", "secondary": "#10b981", "accent": "#f43f5e", "muted": "#94a3b8"}


def build(request: ReportRequest) -> str:
    labels = request.labels
    sections: list[str] = []
    include_js: bool | str = True

    if request.attendance is not None:
        result = attendance.trends(request.attendance)
        figure = go.Figure()
        figure.add_scatter(x=[d["date"] for d in result["daily"]], y=[d["rate"] for d in result["daily"]], mode="markers", name=_plain(labels.daily_rate), marker={"color": COLORS["muted"], "size": 6})
        figure.add_scatter(x=[d["date"] for d in result["daily"]], y=[d["moving_average"] for d in result["daily"]], mode="lines", name=_plain(labels.weekly_average), line={"color": COLORS["primary"], "width": 2})
        figure.update_layout(title=_plain(labels.attendance_rate), yaxis={"range": [0, 100]}, template="plotly_white", height=380)
        sections.append(to_html(figure, include_plotlyjs=include_js, full_html=False))
        include_js = False

        summary = result["summary"] or {}
        trend = getattr(labels, summary.get("trend_direction") or "unknown")
        text = labels.attendance_summary.replace("{rate}", str(summary.get("overall_rate", "—"))).replace("{days}", str(summary.get("school_days", 0))).replace("{trend}", trend)
        sections.append(f"<p>{html.escape(text)}</p>")

    if request.finance is not None:
        result = finance.forecast(request.finance)
        figure = go.Figure()
        months = [m["month"] for m in result["history"]]
        figure.add_bar(x=months, y=[m["collected"] / 100 for m in result["history"]], name=_plain(labels.collected), marker_color=COLORS["secondary"])
        figure.add_bar(x=months, y=[m["expenses"] / 100 for m in result["history"]], name=_plain(labels.expenses), marker_color=COLORS["accent"])
        projected = result["forecast"]["collected"]

        if projected:
            figure.add_scatter(x=[p["month"] for p in projected], y=[p["value"] / 100 for p in projected], mode="lines+markers", name=_plain(labels.forecast), line={"color": COLORS["primary"], "dash": "dash"})

        figure.update_layout(title=_plain(labels.finance), barmode="group", template="plotly_white", height=400)
        sections.append(to_html(figure, include_plotlyjs=include_js, full_html=False))

    title = html.escape(request.title)
    body = "\n".join(sections) or f"<p>{html.escape(labels.no_data)}</p>"

    return f"""<!doctype html>
<html lang="{request.locale}" dir="{request.direction}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{title}</title>
<style>body{{font-family:system-ui,sans-serif;max-width:1000px;margin:2rem auto;padding:0 1rem;color:#1e1b4b}}h1{{background:linear-gradient(90deg,#4f46e5,#c026d3);-webkit-background-clip:text;background-clip:text;color:transparent}}</style>
</head><body><h1>{title}</h1>{body}</body></html>"""


def _plain(text: str) -> str:
    """Plotly reads a little markup (<b>, <a>) in names and titles."""
    return html.escape(text, quote=False)
