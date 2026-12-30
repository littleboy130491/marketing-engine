import { AdditionalFields } from "./additional-fields.jsx";
import { admin } from "./admin-runtime.js";
import { ProfileLinks } from "./profile-links.jsx";
import { Editorial, EditorialEditor } from "./editorial.jsx";
import { Performance } from "./performance.jsx";
import { Reviews } from "./reviews.jsx";
const {
    React,
    inertia: { Link, Head, router, useForm },
    adminUrl,
    registerPage,
    ui: { Button },
} = admin;
const { useState } = React;
const url = (path) => adminUrl("marketing/" + path);
const titles = {
    overview: "Overview",
    reviews: "Agent reviews",
    business: "Business profile",
    discover: "Discover companies",
    prospects: "Prospects",
    competitors: "Competitors",
    insights: "Insights",
    "content-ideas": "Content ideas",
    campaigns: "Campaigns",
    performance: "Performance",
};
function Go({ to, children, primary = false }) {
    return (
        <Link className={primary ? "me-action" : "me-link"} href={url(to)}>
            {children}
        </Link>
    );
}
function Header({ title, detail, children }) {
    return (
        <header>
            <div>
                <h1>{title}</h1>
                <p>{detail}</p>
            </div>
            <div className="me-actions">{children}</div>
        </header>
    );
}
function Errors({ form }) {
    const errors = Object.values(form.errors);
    return errors.length ? <div role="alert">{errors.join(" ")}</div> : null;
}
function Field({
    form,
    name,
    label,
    type = "text",
    options,
    placeholder,
    required = false,
    wide = false,
}) {
    const props = {
        name,
        list: name === "segment" ? "me-segments" : undefined,
        step: type === "number" ? "any" : undefined,
        min: type === "number" ? 0 : undefined,
        required,
        placeholder:
            placeholder ??
            {
                name: "Your company",
                offer: "Products or services and the outcome they deliver",
                audience:
                    "Industries, locations, company size and decision makers",
                advantage: "What makes your offer different?",
                proof: "Customer results, testimonials or credentials",
                market: "Unmet needs and where to find potential buyers",
                company: "Company name",
                contact: "Full name",
                need: "What is blocking them today?",
                strategy: "What would you offer and how would you follow up?",
                title: "e.g. Spring referrals",
                body: "Write your message or use a starter template.",
            }[name],
        "aria-invalid": !!form.errors[name],
        value: form.data[name] ?? "",
        onChange: (e) => form.setData(name, e.target.value),
    };
    return (
        <label className={wide ? "me-wide" : ""}>
            {label}
            {required ? " *" : ""}
            {options ? (
                <select {...props}>
                    {options.map((v) => (
                        <option key={v} value={v}>
                            {v || "Select…"}
                        </option>
                    ))}
                </select>
            ) : type === "area" ? (
                <textarea
                    rows={name === "body" || name === "evidence" ? 7 : 3}
                    {...props}
                />
            ) : (
                <input type={type} {...props} />
            )}
            {form.errors[name] && (
                <small className="me-error">{form.errors[name]}</small>
            )}
        </label>
    );
}
function Pager({ records }) {
    return records.last_page > 1 ? (
        <footer>
            {records.prev_page_url && (
                <Link href={records.prev_page_url}>← Previous</Link>
            )}{" "}
            Page {records.current_page} of {records.last_page}{" "}
            {records.next_page_url && (
                <Link href={records.next_page_url}>Next →</Link>
            )}
        </footer>
    ) : null;
}
const paths = {
    users: "M15 21v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2 M12 7a3.5 3.5 0 1 1-7 0 3.5 3.5 0 1 1 7 0 M16 4a3.5 3.5 0 0 1 0 7 M18 14a5 5 0 0 1 4 5v2",
    search: "M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 1 1 15 0 M16 16l5 5",
    mail: "M4 5h16q2 0 2 2v10q0 2-2 2H4q-2 0-2-2V7q0-2 2-2 M2 7l10 6L22 7",
    target: "M21 12a9 9 0 1 1-9-9 M17 12a5 5 0 1 1-5-5 M12 12l6-6 M17 7V4l3-2v2h2l-2 3Z",
    trophy: "M6 3h12v5a6 6 0 1 1-12 0Z M6 5H2q0 6 5 6 M18 5h4q0 6-5 6 M12 14v6 M7 21h10",
    arrow: "M5 12h14m-6-6 6 6-6 6",
    right: "M9 6l6 6-6 6",
    plus: "M5 12h14M12 5v14",
    check: "M5 12l4 4 10-10",
    building: "M3 21h18 M5 21V3h10v18 M15 9h5v12 M9 7h2m-2 4h2m-2 4h2",
    bars: "M4 20V9m8 11V4m8 16v-7",
    clock: "M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0 M12 7v5l3 2",
};
function Icon({ name, size = 18 }) {
    return (
        <svg
            aria-hidden="true"
            width={size}
            height={size}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
        >
            <path d={paths[name]} />
        </svg>
    );
}
function Cover() {
    return (
        <svg
            aria-hidden="true"
            className="me-art"
            viewBox="0 0 320 200"
            fill="none"
        >
            <defs>
                <linearGradient id="me-paper" x2="1" y2="1">
                    <stop stopColor="#fff" />
                    <stop offset="1" stopColor="#e9efff" />
                </linearGradient>
                <linearGradient id="me-blue" x2="1" y2="1">
                    <stop stopColor="#799aff" />
                    <stop offset="1" stopColor="#3444dc" />
                </linearGradient>
            </defs>
            <g stroke="#9eb4f9" opacity=".6" strokeDasharray="4 5">
                <ellipse
                    cx="161"
                    cy="103"
                    rx="149"
                    ry="67"
                    transform="rotate(-18 161 103)"
                />
                <circle cx="159" cy="103" r="95" />
            </g>
            <g transform="rotate(11 170 100)">
                <rect
                    x="92"
                    y="38"
                    width="157"
                    height="117"
                    rx="14"
                    fill="url(#me-blue)"
                />
                <path
                    stroke="#a2b6ff"
                    strokeWidth="6"
                    strokeLinecap="round"
                    d="M111 56h45"
                />
            </g>
            <g transform="rotate(-9 146 106)">
                <rect
                    x="60"
                    y="55"
                    width="175"
                    height="113"
                    rx="14"
                    fill="#7e92db"
                    opacity=".22"
                />
                <rect
                    x="60"
                    y="49"
                    width="175"
                    height="113"
                    rx="14"
                    fill="url(#me-paper)"
                    stroke="#afc3ff"
                />
                <circle cx="98" cy="87" r="22" fill="#dce6ff" />
                <circle cx="98" cy="81" r="7" fill="#627bf5" />
                <path d="M85 100a13 11 0 0 1 26 0q-13 12-26 0" fill="#627bf5" />
                <path
                    d="M136 79h69"
                    stroke="#627bf5"
                    strokeWidth="8"
                    strokeLinecap="round"
                />
                <path
                    d="M136 95h45M81 128h123M81 142h72"
                    stroke="#c2d1f8"
                    strokeWidth="6"
                    strokeLinecap="round"
                />
            </g>
            <circle
                cx="216"
                cy="137"
                r="27"
                fill="#0baa86"
                stroke="white"
                strokeWidth="5"
            />
            <path
                d="M205 137l8 8 15-17"
                stroke="white"
                strokeWidth="5"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            <path
                d="M52 23q2 13 14 14-12 1-14 14-2-13-14-14 12-1 14-14M267 95q1 9 10 10-9 1-10 10-1-9-10-10 9-1 10-10"
                fill="#6781fa"
            />
            <circle cx="35" cy="151" r="4" fill="#15b59e" />
        </svg>
    );
}
function Empty({ icon, title, children }) {
    return (
        <div className="me-empty">
            <span className="me-symbol">
                <Icon name={icon} size={24} />
            </span>
            <h2>{title}</h2>
            <p>{children}</p>
        </div>
    );
}
const { usePage } = admin.inertia;
const number = (n) =>
    Number(n).toLocaleString(undefined, { maximumFractionDigits: 2 });
function Plan({ data }) {
    const { revenue_goal, deal_value, close_rate, budget, capacity, currency } =
        data;
    if (!(
        revenue_goal > 0 &&
        deal_value > 0 &&
        close_rate > 0 &&
        close_rate <= 100
    ))
        return (
            <p className="me-wide">
                Enter a sales target, average contract and close rate to
                estimate the required pipeline.
            </p>
        );
    const wins = Math.ceil(revenue_goal / deal_value),
        leads = Math.ceil((wins * 100) / close_rate);
    return (
        <div className="me-wide me-notice">
            <b>Monthly targets</b>
            <p>
                {number(wins)} new customers require about {number(leads)}{" "}
                qualified leads at a {close_rate}% close rate.
            </p>
            {budget != null && budget !== "" && (
                <p>
                    Planned spend per qualified lead · {currency?.toUpperCase()}{" "}
                    {number(budget / leads)}. Per new customer ·{" "}
                    {currency?.toUpperCase()} {number(budget / wins)}.
                </p>
            )}
            {capacity != null && capacity !== "" && capacity < wins && (
                <strong>
                    Capacity is short by {wins - capacity} customers. Review
                    price, capacity or the sales goal before increasing spend.
                </strong>
            )}
        </div>
    );
}
function Strategy({ form, kind }) {
    const { strategyFields, business, segmentOptions, samples } =
        usePage().props;
    const suggestions = new Set(
        [
            business?.segment,
            ...(segmentOptions || []),
            ...(samples || []).map((a) => a.segment),
        ].filter(Boolean),
    );
    return (
        <>
            <datalist id="me-segments">
                {[...suggestions].map((s) => (
                    <option value={s} key={s} />
                ))}
            </datalist>
            {Object.entries(strategyFields[kind]).map(
                ([heading, fields], index) => {
                    const names = Object.keys(fields),
                        filled = names.filter((key) =>
                            String(form.data[key] ?? "").trim(),
                        ).length;
                    const hasError = names.some((key) => form.errors[key]);
                    return (
                        <details
                            key={heading}
                            className="me-research"
                            open={hasError || index === 0}
                        >
                            <summary>
                                {heading}{" "}
                                <small>
                                    {filled} / {names.length}
                                </small>
                            </summary>
                            <section className="me-grid">
                                {kind === "prospects" &&
                                    index === 0 &&
                                    business && (
                                        <div className="me-notice me-wide">
                                            <b>
                                                Compare with your ideal customer
                                            </b>
                                            <p>
                                                {business.must_have ||
                                                    business.audience}
                                            </p>
                                            {business.avoid && (
                                                <span>
                                                    Exclude · {business.avoid}
                                                </span>
                                            )}
                                        </div>
                                    )}
                                {Object.entries(fields).map(
                                    ([key, [label, example, type]]) => {
                                        const numeric = [
                                            "money",
                                            "positive",
                                            "integer",
                                            "rate",
                                            "count",
                                        ].includes(type);
                                        return (
                                            <Field
                                                key={key}
                                                form={form}
                                                name={key}
                                                label={label}
                                                placeholder={example}
                                                options={
                                                    Array.isArray(type)
                                                        ? ["", ...type]
                                                        : undefined
                                                }
                                                type={
                                                    numeric
                                                        ? "number"
                                                        : [
                                                                "area",
                                                                "url",
                                                                "date",
                                                            ].includes(type)
                                                          ? type
                                                          : "text"
                                                }
                                            />
                                        );
                                    },
                                )}
                                {kind === "business" &&
                                    names.includes("budget") && (
                                        <Plan data={form.data} />
                                    )}
                                {kind === "campaigns" && (
                                    <div className="me-wide">
                                        <small>
                                            Leave the segment empty to include
                                            all segments. Only eligible
                                            prospects can receive email.
                                        </small>
                                    </div>
                                )}
                            </section>
                        </details>
                    );
                },
            )}
            <section>
                <AdditionalFields
                    rows={form.data.additional_fields}
                    errors={form.errors}
                    onChange={(rows) => form.setData("additional_fields", rows)}
                />
            </section>
        </>
    );
}
function StrategyOverview({ actions, segments, business }) {
    const today = new Date().toLocaleDateString("sv-SE");
    return (
        <>
            {actions.length > 0 && (
                <section>
                    <div className="me-heading">
                        <h2>Next actions</h2>
                        <Go to="prospects">All prospects</Go>
                    </div>
                    {actions.map((a) => (
                        <Link
                            key={a.id}
                            className="me-row"
                            href={url("prospects?edit=" + a.id)}
                        >
                            <div>
                                <b>{a.company}</b>
                                <p>{a.next_action}</p>
                            </div>
                            <span
                                className={
                                    a.follow_up < today ? "me-error" : "me-tag"
                                }
                            >
                                {a.follow_up < today
                                    ? "Overdue · "
                                    : a.follow_up === today
                                      ? "Today · "
                                      : ""}
                                {a.follow_up}
                            </span>
                        </Link>
                    ))}
                </section>
            )}
            {business?.revenue_goal > 0 && (
                <section>
                    <div className="me-heading">
                        <h2>Acquisition plan</h2>
                        <Go to="business">Edit plan</Go>
                    </div>
                    <Plan data={business} />
                </section>
            )}
            {segments.length > 0 && (
                <section>
                    <h2>Pipeline by segment</h2>
                    <p>Current stages across all non-archived prospects.</p>
                    {segments.map((s) => (
                        <GoSegment key={s.segment} item={s} />
                    ))}
                </section>
            )}
        </>
    );
}
function GoSegment({ item: s }) {
    return (
        <Link
            className="me-row"
            href={url("prospects?segment=" + encodeURIComponent(s.segment))}
        >
            <b>{s.segment}</b>
            <span>
                {s.total} prospects · {s.qualified} qualified · {s.wins} won
            </span>
            <Icon name="right" />
        </Link>
    );
}
function Outcomes({ campaign: c, business }) {
    const f = useForm(
        c.outcomes || {
            as_of: new Date().toLocaleDateString("sv-SE"),
            spend: "",
            "Qualified leads": "",
            Meetings: "",
            "New customers": "",
            learning: "",
        },
    );
    const metric = c.metric || "Qualified leads";
    const leads = Number(f.data["Qualified leads"]);
    const customers = Number(f.data["New customers"]);
    const plannedWins =
        business?.deal_value > 0
            ? Math.ceil(business.revenue_goal / business.deal_value)
            : 0;
    const plannedLeads =
        business?.close_rate > 0
            ? Math.ceil((plannedWins * 100) / business.close_rate)
            : 0;
    const qty = f.data[metric],
        budget = c.spend_limit;
    return (
        <details className="me-results">
            <summary>
                {c.outcomes
                    ? metric +
                      " · " +
                      c.outcomes[metric] +
                      (c.target ? " / " + c.target : "") +
                      " · " +
                      c.outcomes.as_of
                    : "Record results"}
            </summary>
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    f.post(url("campaigns/" + c.id + "/outcomes"), {
                        preserveScroll: true,
                    });
                }}
            >
                <p>
                    Update cumulative totals from your sales or ad platform.
                    Saving replaces the previous totals.
                </p>
                <div className="me-grid">
                    {[
                        "as_of",
                        "spend",
                        "Qualified leads",
                        "Meetings",
                        "New customers",
                    ].map((key) => (
                        <Field
                            key={key}
                            name={key}
                            type={key === "as_of" ? "date" : "number"}
                            form={f}
                            required
                            label={
                                key === "as_of"
                                    ? "Results through"
                                    : key === "spend"
                                      ? "Total spend"
                                      : key
                            }
                        />
                    ))}
                </div>
                <div className="me-notice">
                    <b>
                        {metric} · {qty || 0}
                        {c.target ? " / " + c.target : ""}
                    </b>
                    {qty > 0 && f.data.spend !== "" && (
                        <p>
                            Cost per result · {business?.currency}{" "}
                            {number(f.data.spend / qty)}
                        </p>
                    )}
                    {leads > 0 &&
                        f.data.spend !== "" &&
                        plannedLeads > 0 &&
                        business.budget != null && (
                            <p>
                                Cost per qualified lead ·{" "}
                                {number(f.data.spend / leads)} against{" "}
                                {number(business.budget / plannedLeads)}{" "}
                                planned.{" "}
                                {f.data.spend / leads >
                                business.budget / plannedLeads
                                    ? "Check targeting and the offer before increasing spend."
                                    : ""}
                            </p>
                        )}
                    {customers > 0 && f.data.spend !== "" && (
                        <p>
                            Acquisition cost per customer ·{" "}
                            {number(f.data.spend / customers)}
                        </p>
                    )}
                    {c.target && qty !== "" && (
                        <p>
                            {qty >= Number(c.target)
                                ? "Target reached"
                                : c.target - qty + " more needed"}
                        </p>
                    )}
                    {budget != null &&
                        budget !== "" &&
                        Number(f.data.spend) > Number(budget) && (
                            <p>Spend exceeds the campaign budget.</p>
                        )}
                    {c.decision_rule && (
                        <p>Decision rule · {c.decision_rule}</p>
                    )}
                </div>
                <Field
                    name="learning"
                    type="area"
                    label="What worked and what will you change?"
                    form={f}
                />
                <Errors form={f} />
                <Button disabled={f.processing}>Save results</Button>
            </form>
        </details>
    );
}

function Overview({
    business,
    counts,
    eligible,
    recent,
    activity,
    stages,
    campaignCount,
    pendingReviews,
    dueInsights,
    actions,
    segments,
}) {
    const total =
        Object.values(counts).reduce((n, v) => n + Number(v), 0) -
        Number(counts.Archived || 0);
    const steps = [
        [
            !!business,
            "Set up your business profile",
            "Describe your offer and who you want to reach.",
            "business",
            "Set up profile",
        ],
        [
            !!total,
            "Add your first prospect",
            "Find a company or add one from your network.",
            "prospects?new=1",
            "Add prospect",
        ],
        [
            !!campaignCount,
            "Create a campaign",
            "Draft an email or ad and preview the personalized copy.",
            "campaigns?new=Email",
            "Create campaign",
        ],
    ];
    const next = steps.find(([done]) => !done);
    const done = steps.filter(([ok]) => ok).length;
    const metrics = [
        ["users", "Prospects", total, "prospects"],
        [
            "target",
            "Qualified",
            counts.Qualified || 0,
            "prospects?stage=Qualified",
        ],
        ["mail", "Email eligible", eligible, "prospects?stage=Eligible"],
        ["trophy", "Won", counts.Won || 0, "prospects?stage=Won"],
    ];
    const statuses = {
        queued: "Queued",
        sending: "Sending",
        accepted: "Accepted",
        skipped: "Skipped",
        failed: "Failed",
    };
    return (
        <>
            <Header
                title="Overview"
                detail={
                    business?.name || "Your prospects, pipeline and outreach."
                }
            >
                <Link className="me-outline" href={url("discover")}>
                    <Icon name="search" size={16} />
                    Discover
                </Link>
                <Go primary to="prospects?new=1">
                    <Icon name="plus" />
                    Add prospect
                </Go>
            </Header>
            {pendingReviews > 0 && (
                <div className="me-notice me-heading">
                    <b>
                        {pendingReviews} agent{" "}
                        {pendingReviews === 1 ? "proposal" : "proposals"} ready
                        for review
                    </b>
                    <Go primary to="reviews">
                        Review changes <Icon name="arrow" />
                    </Go>
                </div>
            )}
            {dueInsights > 0 && (
                <div className="me-notice me-heading">
                    <b>
                        {dueInsights}{" "}
                        {dueInsights === 1 ? "insight is" : "insights are"} due
                        for a check
                    </b>
                    <Go to="insights?show=due">Check now →</Go>
                </div>
            )}
            {next && (
                <section className="me-banner">
                    <div>
                        <small>GETTING STARTED</small>
                        <h2>{next[1]}</h2>
                        <p>{next[2]}</p>
                        <Go primary to={next[3]}>
                            {next[4]} <Icon name="arrow" size={16} />
                        </Go>
                    </div>
                    <Cover />
                </section>
            )}
            <div className="me-metrics">
                {metrics.map(([icon, label, n, path]) => (
                    <Link key={icon} href={url(path)}>
                        <div>
                            <span>{label}</span>
                            <strong>{n}</strong>
                        </div>
                        <span className={"me-symbol tone-" + icon}>
                            <Icon name={icon} size={20} />
                        </span>
                    </Link>
                ))}
            </div>
            <div className="me-grid">
                <section>
                    <div className="me-heading">
                        <h2>Prospect pipeline</h2>
                        <Go to="prospects">
                            View all <Icon name="arrow" size={15} />
                        </Go>
                    </div>
                    {stages
                        .filter((s) => s !== "Archived")
                        .map((stage) => (
                            <Link
                                key={stage}
                                className="me-stage"
                                href={url("prospects?stage=" + stage)}
                            >
                                <span>{stage}</span>
                                <div>
                                    <i
                                        className={"stage-" + stage}
                                        style={{
                                            width:
                                                ((counts[stage] || 0) * 100) /
                                                    Math.max(1, total) +
                                                "%",
                                        }}
                                    />
                                </div>
                                <b>{counts[stage] || 0}</b>
                            </Link>
                        ))}
                </section>
                {next ? (
                    <section>
                        <div className="me-heading">
                            <h2>Setup checklist</h2>
                            <small>{done} of 3 complete</small>
                        </div>
                        {steps.map(([ok, title, detail, href], i) => (
                            <Link
                                className="me-step"
                                key={title}
                                href={url(
                                    ok
                                        ? [
                                              "business",
                                              "prospects",
                                              "campaigns",
                                          ][i]
                                        : href,
                                )}
                            >
                                <span
                                    className={
                                        ok
                                            ? "is-done"
                                            : next[1] === title
                                              ? "is-next"
                                              : ""
                                    }
                                >
                                    {ok ? (
                                        <Icon name="check" size={16} />
                                    ) : (
                                        i + 1
                                    )}
                                </span>
                                {title}
                                <Icon name="right" size={15} />
                            </Link>
                        ))}
                    </section>
                ) : (
                    <Activity activity={activity} statuses={statuses} />
                )}
            </div>
            <StrategyOverview
                actions={actions}
                segments={segments}
                business={business}
            />
            {recent.length > 0 && (
                <section>
                    <div className="me-heading">
                        <h2>Recently updated</h2>
                        <Icon name="clock" />
                    </div>
                    {recent.map((r) => (
                        <Link
                            className="me-row"
                            href={url(r.kind + "?edit=" + r.id)}
                            key={r.id}
                        >
                            <span className="me-initial">{r.company[0]}</span>
                            <b>{r.company}</b>
                            <span className="me-tag">
                                {r.kind === "competitors"
                                    ? "Competitor"
                                    : r.stage}
                            </span>
                            <time>
                                {new Date(r.updated_at).toLocaleDateString(
                                    undefined,
                                    { day: "numeric", month: "short" },
                                )}
                            </time>
                            <Icon name="right" size={16} />
                        </Link>
                    ))}
                </section>
            )}
            {next && Object.keys(activity).length > 0 && (
                <Activity activity={activity} statuses={statuses} />
            )}
        </>
    );
}
function Activity({ activity, statuses }) {
    return (
        <section>
            <div className="me-heading">
                <h2>Email activity</h2>
                <Go to="campaigns">
                    Campaigns <Icon name="arrow" size={15} />
                </Go>
            </div>
            {Object.entries(statuses).map(([id, label]) => (
                <div key={id} className="me-status">
                    {label}
                    <b>{activity[id] || 0}</b>
                </div>
            ))}
            <p>
                Accepted by the mail server. Delivery and opens aren’t tracked.
            </p>
        </section>
    );
}
function Business({ business }) {
    const f = useForm(business || {});
    return (
        <>
            <Header
                title="Business profile"
                detail="Give your team and connected AI agents a shared brief."
            />
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    f.post(url("business"), {
                        onSuccess: () => {
                            if (!business) router.get(url("overview"));
                        },
                    });
                }}
            >
                <section className="me-grid">
                    <Field
                        form={f}
                        name="name"
                        label="Business name"
                        required
                    />
                    <Field
                        form={f}
                        name="website"
                        label="Primary website"
                        type="url"
                        placeholder="https://"
                    />
                    <ProfileLinks
                        links={f.data.links}
                        primary={f.data.website}
                        errors={f.errors}
                        onChange={(links) => f.setData("links", links)}
                    />
                    {Object.entries({
                        offer: "What do you offer?",
                        audience: "Ideal customer and demographics",
                        advantage: "Why choose you?",
                        proof: "Reputation and results",
                        market: "Market gaps and channels",
                    }).map(([k, label]) => (
                        <Field
                            key={k}
                            form={f}
                            name={k}
                            label={label}
                            type="area"
                            required={["offer", "audience"].includes(k)}
                            wide={k === "market"}
                        />
                    ))}
                </section>
                <Strategy form={f} kind="business" />
                <Errors form={f} />
                <div className="me-actions">
                    <Button disabled={f.processing}>
                        {f.processing ? "Saving…" : "Save profile"}
                    </Button>
                    {business && <Go to="overview">Back to overview</Go>}
                </div>
            </form>
        </>
    );
}
function Editor({ record, kind, stages, cancel }) {
    const prospect = kind === "prospects";
    const f = useForm({
        kind,
        stage: "New",
        ...record,
        consent: record.suppressed ? "" : record.consent || "",
        opt_in: record.consented_at && !record.suppressed ? true : undefined,
    });
    const fields = prospect
        ? {
              condition: "Current situation",
              need: "Problem to solve",
              goal: "Desired outcome",
              channel: "How to reach them",
              strategy: "Outreach strategy",
          }
        : {
              offer: "Offer and pricing",
              strength: "Strengths",
              weakness: "Weaknesses",
              gap: "Opportunity to differentiate",
          };
    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                f.transform((d) => {
                    const data = { ...d };
                    if (!data.opt_in) {
                        delete data.opt_in;
                        data.consent = null;
                    }
                    return data;
                });
                f.post(url("accounts" + (record.id ? "/" + record.id : "")), {
                    onSuccess: cancel,
                });
            }}
        >
            <Header
                title={
                    (record.id ? "Edit " : "Add ") +
                    (prospect ? "prospect" : "competitor")
                }
                detail={
                    record.id
                        ? record.company
                        : "Start with the company name. You can add research later."
                }
            >
                <Button type="button" variant="outline" onClick={cancel}>
                    Cancel
                </Button>
                <Button type="submit" disabled={f.processing}>
                    {f.processing
                        ? "Saving…"
                        : "Save " + (prospect ? "prospect" : "competitor")}
                </Button>
            </Header>
            <section className="me-grid">
                <Field form={f} name="company" label="Company" required />
                <Field
                    form={f}
                    name="website"
                    label="Primary website"
                    type="url"
                    placeholder="https://"
                />
                {prospect && (
                    <>
                        <Field form={f} name="contact" label="Contact name" />
                        <Field
                            form={f}
                            name="stage"
                            label="Stage"
                            options={stages}
                        />
                        <label>
                            Email
                            <input
                                type="email"
                                value={f.data.email || ""}
                                onChange={(e) =>
                                    f.setData({
                                        ...f.data,
                                        email: e.target.value,
                                        opt_in: false,
                                        consent: "",
                                    })
                                }
                            />
                        </label>
                        <div>
                            {record.suppressed &&
                            record.email === f.data.email ? (
                                <p>Unsubscribed. Email is blocked.</p>
                            ) : (
                                <>
                                    <label>
                                        <input
                                            type="checkbox"
                                            checked={!!f.data.opt_in}
                                            disabled={!f.data.email}
                                            onChange={(e) =>
                                                f.setData(
                                                    "opt_in",
                                                    e.target.checked,
                                                )
                                            }
                                        />{" "}
                                        Confirmed marketing opt-in
                                    </label>
                                    {f.data.opt_in && (
                                        <Field
                                            form={f}
                                            name="consent"
                                            label="Proof of consent, source and date"
                                            required
                                        />
                                    )}
                                </>
                            )}
                        </div>
                    </>
                )}
                <ProfileLinks
                    links={f.data.links}
                    primary={f.data.website}
                    errors={f.errors}
                    onChange={(links) => f.setData("links", links)}
                />
            </section>
            {prospect && record.recommendation && (
                <div className="me-notice">
                    <b>Last saved assessment · {record.recommendation}</b>
                    <p>
                        Based on fit, problem evidence, buying window, budget
                        and access to the decision maker. Save changes to
                        reassess.
                    </p>
                </div>
            )}
            <Strategy form={f} kind={kind} />
            <details
                className="me-research"
                open={!!record.id || !!record.evidence}
            >
                <summary>
                    Research &amp;{" "}
                    {prospect ? "outreach strategy" : "competitive analysis"}
                </summary>
                <section className="me-grid">
                    {Object.entries(fields).map(([k, label]) => (
                        <Field
                            key={k}
                            form={f}
                            name={k}
                            label={label}
                            type="area"
                            wide={k === "strategy"}
                        />
                    ))}
                    <Field
                        form={f}
                        name="evidence"
                        label="Research notes and sources"
                        type="area"
                        wide
                    />
                </section>
            </details>
            <Errors form={f} />
            <div className="me-actions">
                <Button type="submit" disabled={f.processing}>
                    {f.processing
                        ? "Saving…"
                        : "Save " + (prospect ? "prospect" : "competitor")}
                </Button>
                <Button type="button" variant="outline" onClick={cancel}>
                    Cancel
                </Button>
            </div>
        </form>
    );
}
function Accounts({ page, records, filters, edit, stages, segmentOptions }) {
    const [record, set] = useState(
        edit || (new URLSearchParams(location.search).has("new") ? {} : null),
    );
    const prospect = page === "prospects";
    const type = prospect ? "prospect" : "competitor";
    const [query, update] = useState(filters.q || "");
    const [stage, select] = useState(filters.stage || "");
    const [segment, chooseSegment] = useState(filters.segment || "");
    const filtered = filters.q || filters.stage || filters.segment;
    function search(stageValue = stage, segmentValue = segment) {
        router.get(
            url(page),
            {
                q: query || undefined,
                stage: stageValue || undefined,
                segment: segmentValue || undefined,
            },
            { preserveScroll: true },
        );
    }
    if (record)
        return (
            <Editor
                kind={page}
                record={record}
                stages={stages}
                cancel={() => {
                    set(null);
                    if (
                        location.search.includes("edit=") ||
                        location.search.includes("new=")
                    )
                        router.get(url(page));
                }}
            />
        );
    return (
        <>
            <Header
                title={titles[page]}
                detail={
                    prospect
                        ? "Track customer needs, contact details and qualification."
                        : "Compare offers and find gaps in the market."
                }
            >
                <Link className="me-outline" href={url("discover")}>
                    <Icon name="search" size={16} />
                    Discover
                </Link>
                <Button onClick={() => set({})}>
                    <Icon name="plus" />
                    Add {type}
                </Button>
            </Header>
            <section className="me-table">
                <form
                    className="me-actions me-filter"
                    onSubmit={(e) => {
                        e.preventDefault();
                        search();
                    }}
                >
                    <input
                        type="search"
                        aria-label="Search"
                        name="q"
                        value={query}
                        onChange={(e) => update(e.target.value)}
                        placeholder={
                            prospect
                                ? "Search company, contact or email"
                                : "Search companies"
                        }
                    />
                    {segmentOptions.length > 0 && (
                        <select
                            aria-label="Segment"
                            value={segment}
                            onChange={(e) => {
                                chooseSegment(e.target.value);
                                search(stage, e.target.value);
                            }}
                        >
                            <option value="">All segments</option>
                            {segmentOptions.map((s) => (
                                <option key={s}>{s}</option>
                            ))}
                        </select>
                    )}
                    {prospect && (
                        <select
                            aria-label="Stage"
                            name="stage"
                            value={stage}
                            onChange={(e) => {
                                select(e.target.value);
                                search(e.target.value);
                            }}
                        >
                            <option value="">All stages</option>
                            {[...stages, "Eligible"].map((s) => (
                                <option key={s} value={s}>
                                    {s === "Eligible" ? "Email eligible" : s}
                                </option>
                            ))}
                        </select>
                    )}
                    <Button type="submit" variant="outline">
                        <Icon name="search" size={16} />
                        Search
                    </Button>
                    {filtered && <Go to={page}>Clear filters</Go>}
                </form>
                {!records.total ? (
                    <Empty
                        icon={
                            filtered
                                ? "search"
                                : prospect
                                  ? "users"
                                  : "building"
                        }
                        title={filtered ? "No matches" : "No " + page + " yet"}
                    >
                        {filtered
                            ? "Try a different search or clear your filters."
                            : "Add a " +
                              type +
                              " manually or use Discover to find companies online."}
                    </Empty>
                ) : (
                    <>
                        <div className="me-company me-columns">
                            <span>Company ({records.total})</span>
                            <span>{prospect ? "Contact" : "Offer"}</span>
                            <span>
                                {prospect ? "Recommendation" : "Opportunity"}
                            </span>
                            <span>{prospect ? "Stage" : ""}</span>
                        </div>
                        {records.data.map((r) => (
                            <button
                                className="me-company"
                                key={r.id}
                                onClick={() => set(r)}
                            >
                                <span>
                                    <span className="me-initial">
                                        {r.company[0]}
                                    </span>
                                    <strong>
                                        {r.company}
                                        <small>{r.segment}</small>
                                        {!!r.links?.length && (
                                            <small>
                                                {r.links.length +
                                                    (r.website ? 1 : 0)}{" "}
                                                saved links
                                            </small>
                                        )}
                                    </strong>
                                </span>
                                <span>
                                    {prospect
                                        ? r.contact ||
                                          r.email ||
                                          r.channel ||
                                          "—"
                                        : r.offer || "—"}
                                    <small>
                                        {prospect
                                            ? r.contact && r.email
                                            : r.website}
                                    </small>
                                </span>
                                <span>
                                    {prospect ? (
                                        <>
                                            {r.recommendation || r.stage}
                                            <small>
                                                {r.suppressed
                                                    ? "Unsubscribed"
                                                    : r.consented_at
                                                      ? "Opted in"
                                                      : "No opt-in"}
                                            </small>
                                        </>
                                    ) : (
                                        r.counter_move || r.gap || "—"
                                    )}
                                </span>
                                <span>
                                    {prospect && (
                                        <span
                                            className={
                                                "me-tag stage-" + r.stage
                                            }
                                        >
                                            {r.stage}
                                        </span>
                                    )}
                                    <Icon name="right" size={16} />
                                </span>
                            </button>
                        ))}
                        <Pager records={records} />
                    </>
                )}
            </section>
        </>
    );
}
// Search results arrive as Markdown. Shown and saved as plain text.
function plain(text) {
    return (text || "")
        .replace(/!\[[^\]]*\]\([^)]*\)/g, " ")
        .replace(/\[([^\]]*)\]\([^)]*\)/g, "$1")
        .replace(/\[(?:\.{3}|…)\]/g, "…")
        .replace(/^[ \t|:-]+\n?$/gm, "")
        .replace(/^[ \t]*\||\|[ \t]*$/gm, "")
        .replace(/(^|\s)#{1,6}(?=\s)/g, "$1")
        .replace(/\*{2,}|~{2,}|_{2,}|`+/g, " ")
        .replace(/^[ \t]*[*+-][ \t]+/gm, "• ")
        .replace(/[ \t]+[*|][ \t]+/g, " · ")
        .replace(/[ \t]+/g, " ")
        .replace(/ ?\n ?/g, "\n")
        .replace(/\n{3,}/g, "\n\n")
        .trim();
}
function Result({ item, page, reading, disabled, onRead, onSave }) {
    const [open, setOpen] = useState(false);
    const [shown, show] = useState(true);
    const text = plain(item.evidence).replace(/\n+/g, " ");
    const long = text.length > 180;
    const saved = { ...item, evidence: page ? plain(page) : text };
    const targets = {
        prospects: "Prospect",
        competitors: "Competitor",
        insights: "Insight",
        content_ideas: "Content idea",
    };
    return (
        <section className="me-result">
            <h2>{item.company}</h2>
            <a
                className="me-link"
                href={item.website}
                title={item.website}
                target="_blank"
                rel="noreferrer"
            >
                {new URL(item.website).hostname.replace(/^www\./, "")} ↗
            </a>
            {text && <p className={open || !long ? "" : "me-clamp"}>{text}</p>}
            {long && (
                <button
                    type="button"
                    className="me-more"
                    aria-expanded={open}
                    onClick={() => setOpen(!open)}
                >
                    {open ? "Show less" : "Show more"}
                </button>
            )}
            {page && shown && (
                <pre className="me-page" tabIndex={0} aria-label="Page text">
                    {plain(page)}
                </pre>
            )}
            <button
                type="button"
                className="me-more"
                disabled={disabled}
                aria-expanded={page ? shown : undefined}
                onClick={() => (page ? show(!shown) : onRead())}
            >
                {reading
                    ? "Reading page…"
                    : page
                      ? shown
                          ? "Hide page text"
                          : "Show page text"
                      : "Read full page"}
            </button>
            <div
                className="me-result-actions"
                role="group"
                aria-label={"Save " + item.company + " as"}
            >
                <small>Save as</small>
                {Object.entries(targets).map(([kind, label]) => (
                    <Button
                        key={kind}
                        variant="outline"
                        onClick={() => onSave(kind, saved)}
                    >
                        {label}
                    </Button>
                ))}
            </div>
        </section>
    );
}
// A result as the start of an insight or idea: its source and an excerpt. The finding or angle is for the person to write.
function draftFrom({ kind, company, website, evidence }, statuses) {
    const draft = {
        title: company,
        status: statuses[kind][0],
        links: [{ type: "Source", url: website, label: company.slice(0, 100) }],
    };
    return kind === "insights"
        ? { ...draft, evidence: evidence.slice(0, 3000) }
        : {
              ...draft,
              additional_fields: evidence
                  ? [
                        {
                            label: "Source excerpt",
                            type: "Note",
                            value: evidence.slice(0, 2000),
                            source_url: website,
                        },
                    ]
                  : [],
          };
}
function Discover(props) {
    const { business, providers, available, results, stages } = props;
    const [provider, choose] = useState(available[0] || "firecrawl");
    const connected = available.includes(provider);
    const f = useForm({
        query:
            business?.search_terms ||
            [business?.segment, business?.location].filter(Boolean).join(" ") ||
            "",
    });
    const [record, set] = useState(null);
    const [list, save] = useState(results);
    const [pages, setPages] = useState({});
    const [reading, setReading] = useState(null);
    if (["insights", "content_ideas"].includes(record?.kind))
        return (
            <EditorialEditor
                {...props}
                page={record.kind.replace("_", "-")}
                kind={record.kind}
                record={draftFrom(record, props.statuses)}
                requiredFields={props.requiredFields[record.kind]}
                Field={Field}
                Header={Header}
                Errors={Errors}
                close={() => set(null)}
            />
        );
    if (record?.kind)
        return (
            <Editor
                record={record}
                kind={record.kind}
                stages={stages}
                cancel={() => set(null)}
            />
        );
    return (
        <>
            <Header
                title="Discover"
                detail="Search the web, then save what you find as a prospect, competitor, insight or content idea."
            >
                <Go to="prospects?new=1">Add manually</Go>
            </Header>
            <section>
                {!connected && (
                    <div className="me-notice">
                        <b>Web search needs a connection</b>
                        <p>
                            Configure FIRECRAWL_API_KEY or TAVILY_API_KEY in the
                            application environment. You can still add companies
                            manually.
                        </p>
                        <div className="me-actions">
                            <Go to="prospects?new=1">Add prospect →</Go>
                            <Go to="competitors?new=1">Add competitor →</Go>
                        </div>
                    </div>
                )}
                <form
                    className="me-actions"
                    onSubmit={(e) => {
                        e.preventDefault();
                        set(null);
                        f.transform((d) => ({ ...d, provider }));
                        f.post(url("discover"), {
                            onSuccess: (p) => {
                                setPages({});
                                save(p.props.results);
                            },
                        });
                    }}
                >
                    <select
                        aria-label="Discovery provider"
                        disabled={!connected || f.processing}
                        value={provider}
                        onChange={(e) => {
                            choose(e.target.value);
                            f.clearErrors();
                            set(null);
                            save(null);
                        }}
                    >
                        {Object.entries(providers).map(([id, name]) => (
                            <option
                                key={id}
                                value={id}
                                disabled={!available.includes(id)}
                            >
                                {name}
                                {!available.includes(id) &&
                                    " (API key required)"}
                            </option>
                        ))}
                    </select>
                    <input
                        disabled={!connected}
                        aria-label="Search the web"
                        placeholder="e.g. Independent hotels in Bali"
                        required
                        value={f.data.query}
                        onChange={(e) => f.setData("query", e.target.value)}
                    />
                    <Button disabled={!connected || f.processing}>
                        {f.processing ? "Working…" : "Search web"}
                    </Button>
                </form>
                {connected && business && (
                    <div className="me-actions me-suggestions">
                        {[
                            [
                                "Find prospects",
                                business.search_terms ||
                                    [business.segment, business.location]
                                        .filter(Boolean)
                                        .join(" "),
                            ],
                            [
                                "Find alternatives",
                                [business.offer, business.location]
                                    .filter(Boolean)
                                    .join(" "),
                            ],
                            [
                                "Buying signals",
                                [business.segment, business.trigger_events]
                                    .filter(Boolean)
                                    .join(" "),
                            ],
                            [
                                "Market trends",
                                business.segment &&
                                    [business.segment, business.location, "trends"]
                                        .filter(Boolean)
                                        .join(" "),
                            ],
                            [
                                "Audience questions",
                                business.segment &&
                                    business.segment + " common questions",
                            ],
                        ]
                            .filter(([, v]) => v)
                            .map(([label, v]) => (
                                <button
                                    type="button"
                                    key={label}
                                    className="me-tag"
                                    onClick={() =>
                                        f.setData("query", v.slice(0, 300))
                                    }
                                >
                                    {label}
                                </button>
                            ))}
                    </div>
                )}
                <Errors form={f} />
            </section>
            {list?.length === 0 && (
                <section>
                    <Empty icon="search" title="No matches">
                        Try a broader search or remove a location.
                    </Empty>
                </section>
            )}
            {list?.map((r) => (
                <Result
                    key={r.website}
                    item={r}
                    page={pages[r.website]}
                    reading={reading === r.website}
                    disabled={f.processing}
                    onSave={(kind, item) => {
                        set({ ...item, kind });
                        window.scrollTo(0, 0);
                    }}
                    onRead={() => {
                        setReading(r.website);
                        f.transform(() => ({ provider, url: r.website }));
                        f.post(url("discover"), {
                            preserveScroll: true,
                            onSuccess: (p) =>
                                setPages((all) => ({
                                    ...all,
                                    [r.website]: p.props.research,
                                })),
                            onFinish: () => setReading(null),
                        });
                    }}
                />
            ))}
        </>
    );
}
function Preview({ draft, person, business }) {
    const expand = (text) =>
        text.replace(
            /\{(\w+)\}/g,
            (_, key) =>
                (key === "business"
                    ? business?.name
                    : ["cta", "destination"].includes(key)
                      ? draft[key]
                      : [
                              "offer",
                              "advantage",
                              "promise",
                              "entry_offer",
                          ].includes(key)
                        ? business?.[key]
                        : person?.[key]) || "[" + key + " missing]",
        );
    const subject = expand(draft.subject),
        body = expand(draft.body);
    return (
        <div>
            <h2>Preview{person && " · " + person.company}</h2>
            {!person && <p>Add a prospect to preview personalized fields.</p>}
            <b>{subject}</b>
            <pre>{body}</pre>
            {draft.channel === "Email" && (
                <p>An unsubscribe link will be added automatically.</p>
            )}
            {draft.channel === "Ad" && (
                <Button
                    type="button"
                    variant="outline"
                    onClick={async () => {
                        try {
                            await navigator.clipboard.writeText(
                                subject + "\n" + body,
                            );
                            admin.ui.toast.success("Copied");
                        } catch {
                            admin.ui.toast.error(
                                "Select and copy the preview manually.",
                            );
                        }
                    }}
                >
                    Copy ad
                </Button>
            )}
        </div>
    );
}
function Composer({ draft, variables, business, samples, cancel }) {
    const f = useForm(draft);
    const [index, select] = useState(0);
    const people = samples.filter(
        (p) => !f.data.segment || p.segment === f.data.segment.trim(),
    );
    const [target, focus] = useState("body");
    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                f.post(url("campaigns" + (draft.id ? "/" + draft.id : "")), {
                    onSuccess: cancel,
                });
            }}
        >
            <Header
                title="Campaign editor"
                detail="Save a draft, then review your audience before launching."
            >
                <Button type="button" variant="outline" onClick={cancel}>
                    Cancel
                </Button>
                <Button disabled={f.processing}>Save draft</Button>
            </Header>
            <Errors form={f} />
            <section className="me-grid">
                <Field form={f} name="title" label="Campaign name" required />
                <Field
                    form={f}
                    name="channel"
                    label="Channel"
                    options={["Email", "Ad"]}
                />
            </section>
            <Strategy kind="campaigns" form={f} />
            {business && (
                <div className="me-notice">
                    <b>Offer · {business.entry_offer || business.offer}</b>
                    <p>{business.promise || business.advantage}</p>
                    {business.proof && <p>Proof · {business.proof}</p>}
                </div>
            )}
            <div className="me-grid">
                <section
                    onFocus={(e) => {
                        if (["subject", "body"].includes(e.target.name))
                            focus(e.target.name);
                    }}
                >
                    <Field
                        form={f}
                        name="subject"
                        label={
                            f.data.channel === "Email" ? "Subject" : "Headline"
                        }
                        required
                    />
                    <Field
                        form={f}
                        name="body"
                        label="Message"
                        type="area"
                        required
                    />
                    <button
                        className="me-link"
                        type="button"
                        onClick={() => {
                            if (
                                (f.data.body || f.data.subject) &&
                                !confirm("Replace the subject and message?")
                            )
                                return;
                            f.setData({
                                ...f.data,
                                ...(f.data.channel === "Email"
                                    ? {
                                          subject: "A suggestion for {company}",
                                          body: "Hi {contact},\n\nCould we help with {need}? At {business}, we offer {offer}. Would it help if I sent a short plan for {company}?\n\nBest,\n{business}",
                                      }
                                    : {
                                          subject: "Ready to reach your goal?",
                                          body: "{offer} from {business}. {advantage} Learn more today.",
                                      }),
                            });
                        }}
                    >
                        Use a starter template
                    </button>
                    <p>Insert into {target}</p>
                    <div className="me-actions">
                        {variables.map((k) => (
                            <button
                                type="button"
                                key={k}
                                className="me-tag"
                                onClick={() => {
                                    const el = document.querySelector(
                                            '.me [name="' + target + '"]',
                                        ),
                                        pos = el.selectionStart,
                                        text = f.data[target];
                                    f.setData(
                                        target,
                                        text.slice(0, pos) +
                                            "{" +
                                            k +
                                            "}" +
                                            text.slice(el.selectionEnd),
                                    );
                                    requestAnimationFrame(() => {
                                        el.focus();
                                        el.setSelectionRange(
                                            pos + k.length + 2,
                                            pos + k.length + 2,
                                        );
                                    });
                                }}
                            >
                                {"{" + k + "}"}
                            </button>
                        ))}
                    </div>
                </section>
                <section>
                    {people.length > 0 && (
                        <select
                            aria-label="Preview recipient"
                            value={index}
                            onChange={(e) => select(e.target.value)}
                        >
                            {people.map((a, i) => (
                                <option key={a.id} value={i}>
                                    {a.company}
                                </option>
                            ))}
                        </select>
                    )}
                    <Preview
                        draft={f.data}
                        person={people[index] || people[0]}
                        business={business}
                    />
                </section>
            </div>
            <Button type="submit" disabled={f.processing}>
                {f.processing ? "Saving…" : "Save draft"}
            </Button>
        </form>
    );
}
function LaunchRequest({ request, children }) {
    return (
        <div className="me-notice">
            <b>
                An agent asks to send this to {request.ids.length} recipients
            </b>
            <p>
                {request.agent} · {new Date(request.at).toLocaleString()}
            </p>
            <pre>{request.reason}</pre>
            {children}
        </div>
    );
}
function Review({ draft, business, audience: all, live, canSend, cancel }) {
    const audience = all.filter(
        (a) => !draft.segment || a.segment === draft.segment,
    );
    // An agent's request only ticks the boxes; people who are no longer eligible stay out.
    const asked = audience.filter((a) =>
        draft.launch_request?.ids.includes(a.id),
    );
    const f = useForm({
        ids: asked.map((a) => a.id),
        reviews: Object.fromEntries(asked.map((a) => [a.id, a.review])),
        confirm: false,
        version: draft.version,
    });
    const [person, show] = useState(asked[0] || audience[0]);
    const select = (ids) =>
        f.setData({
            ...f.data,
            ids,
            confirm: false,
            reviews: Object.fromEntries(
                audience
                    .filter((a) => ids.includes(a.id))
                    .map((a) => [a.id, a.review]),
            ),
        });
    return (
        <>
            <Header
                title={draft.title}
                detail="Only qualified prospects with confirmed consent appear here."
            >
                <Button variant="outline" onClick={cancel}>
                    Back to campaigns
                </Button>
            </Header>
            {draft.launch_request && (
                <LaunchRequest request={draft.launch_request}>
                    {asked.length < draft.launch_request.ids.length && (
                        <p>
                            {draft.launch_request.ids.length - asked.length} of
                            them can no longer receive it and are left out.
                        </p>
                    )}
                </LaunchRequest>
            )}
            {!live && (
                <p>
                    Live sending is off. Configure SMTP and enable
                    MARKETING_LIVE_SEND.
                </p>
            )}
            {!canSend && <p>You need campaign launch permission to send.</p>}
            <div className="me-grid">
                <section>
                    <h2>
                        {f.data.ids.length} of {audience.length} recipients
                        selected
                    </h2>
                    <p>Segment · {draft.segment || "All segments"}</p>
                    <p>
                        Unsubscribed contacts and prospects marked Mismatch, No
                        need or Budget unavailable are excluded.
                    </p>
                    {audience.length ? (
                        <button
                            className="me-link"
                            onClick={() =>
                                select(
                                    f.data.ids.length
                                        ? []
                                        : audience
                                              .slice(0, 500)
                                              .map((a) => a.id),
                                )
                            }
                        >
                            {f.data.ids.length
                                ? "Clear selection"
                                : "Select first " +
                                  Math.min(500, audience.length)}
                        </button>
                    ) : (
                        <Go to="prospects">Review prospects →</Go>
                    )}
                    <div className="me-list">
                        {audience.map((a) => (
                            <div className="me-row" key={a.id}>
                                <label>
                                    <input
                                        type="checkbox"
                                        checked={f.data.ids.includes(a.id)}
                                        onChange={(e) => {
                                            show(a);
                                            select(
                                                e.target.checked
                                                    ? [...f.data.ids, a.id]
                                                    : f.data.ids.filter(
                                                          (id) => id !== a.id,
                                                      ),
                                            );
                                        }}
                                    />
                                    {a.company}
                                    <p>{a.email}</p>
                                </label>
                                <button
                                    className="me-link"
                                    onClick={() => show(a)}
                                >
                                    Preview
                                </button>
                            </div>
                        ))}
                    </div>
                </section>
                <section>
                    <Preview
                        draft={draft}
                        business={business}
                        person={person}
                    />
                </section>
            </div>
            <Errors form={f} />
            <label>
                <input
                    type="checkbox"
                    checked={f.data.confirm}
                    onChange={(e) => f.setData("confirm", e.target.checked)}
                />{" "}
                I reviewed this message and the selected recipients.
            </label>
            <Button
                disabled={
                    !live ||
                    !canSend ||
                    !f.data.confirm ||
                    !f.data.ids.length ||
                    f.processing
                }
                onClick={() =>
                    f.post(url("campaigns/" + draft.id + "/launch"), {
                        onSuccess: cancel,
                    })
                }
            >
                Send to {f.data.ids.length} recipients
            </Button>
        </>
    );
}
function Campaigns(props) {
    const start = (channel) => ({ title: "", channel, subject: "", body: "" });
    const [draft, set] = useState(() =>
            new URLSearchParams(location.search).get("new") === "Email"
                ? start("Email")
                : null,
        ),
        [review, launch] = useState(null);
    if (review)
        return <Review {...props} draft={review} cancel={() => launch(null)} />;
    if (draft)
        return (
            <Composer
                {...props}
                draft={draft}
                cancel={() => {
                    set(null);
                    if (location.search.includes("new="))
                        router.get(url("campaigns"));
                }}
            />
        );
    return (
        <>
            <Header
                title="Campaigns"
                detail="Personalize email and ad copy with your prospect research."
            >
                <Button onClick={() => set(start("Email"))}>
                    <Icon name="plus" />
                    New campaign
                </Button>
            </Header>
            {!props.records.total && (
                <div className="me-grid">
                    {["Email", "Ad"].map((channel) => (
                        <section key={channel}>
                            <div className="me-heading">
                                <span className="me-symbol">
                                    <Icon
                                        name={
                                            channel === "Ad" ? "target" : "mail"
                                        }
                                    />
                                </span>
                            </div>
                            <h2>
                                {channel === "Ad"
                                    ? "Ad copy"
                                    : "Email campaign"}
                            </h2>
                            <p>
                                {channel === "Ad"
                                    ? "Write a headline and message, then copy them to your ad platform."
                                    : "Personalize a message and review opted-in recipients before sending."}
                            </p>
                            <Button
                                variant="outline"
                                onClick={() => set(start(channel))}
                            >
                                {channel === "Ad"
                                    ? "Write an ad"
                                    : "Draft an email"}
                                <Icon name="arrow" />
                            </Button>
                        </section>
                    ))}
                </div>
            )}
            {props.records.total > 0 && (
                <section>
                    {props.records.data.map((c) => (
                        <div className="me-row" key={c.id}>
                            <div>
                                <small>
                                    {c.channel} ·{" "}
                                    {c.launched_at ? "Launched" : "Draft"}
                                </small>
                                <h2>{c.title}</h2>
                                <small>
                                    {[c.segment, c.objective]
                                        .filter(Boolean)
                                        .join(" · ")}
                                </small>
                                <p>{c.subject}</p>
                                {c.launch_request && !c.launched_at && (
                                    <LaunchRequest request={c.launch_request}>
                                        {props.canSend && (
                                            <button
                                                className="me-link"
                                                onClick={() =>
                                                    router.post(
                                                        url(
                                                            "campaigns/" +
                                                                c.id +
                                                                "/decline-launch",
                                                        ),
                                                        {},
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                Decline request
                                            </button>
                                        )}
                                    </LaunchRequest>
                                )}
                                {c.launched_at && (
                                    <details>
                                        <summary>View message</summary>
                                        <pre>{c.body}</pre>
                                    </details>
                                )}
                            </div>
                            <div className="me-actions">
                                {c.launched_at ? (
                                    props.stats[c.id]?.map((s) => (
                                        <span className="me-tag" key={s.status}>
                                            {s.total} {s.status}
                                        </span>
                                    ))
                                ) : (
                                    <>
                                        <Button
                                            variant="outline"
                                            onClick={() => set(c)}
                                        >
                                            Edit
                                        </Button>
                                        {c.channel === "Email" && (
                                            <Button onClick={() => launch(c)}>
                                                Review & send
                                            </Button>
                                        )}
                                    </>
                                )}
                            </div>
                            {(c.channel === "Ad" || c.launched_at) && (
                                <Outcomes
                                    campaign={c}
                                    business={props.business}
                                />
                            )}
                        </div>
                    ))}
                    <Pager records={props.records} />
                </section>
            )}
        </>
    );
}
function Workspace(props) {
    const Page = {
        overview: Overview,
        reviews: Reviews,
        business: Business,
        discover: Discover,
        prospects: Accounts,
        competitors: Accounts,
        insights: Editorial,
        "content-ideas": Editorial,
        campaigns: Campaigns,
        performance: Performance,
    }[props.page];
    return (
        <div className="me">
            <Head title={titles[props.page]} />
            <Page
                key={props.page}
                {...props}
                {...(Page === Editorial || Page === Performance
                    ? { Field, Header, Errors, Pager }
                    : {})}
            />
        </div>
    );
}
registerPage("Marketing/Workspace", Workspace);
