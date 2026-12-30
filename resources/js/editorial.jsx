import { admin } from "./admin-runtime.js";
import { AdditionalFields } from "./additional-fields.jsx";
import { ProfileLinks, SavedLinks } from "./profile-links.jsx";

const {
    React,
    adminUrl,
    inertia: { Link, useForm, router },
    ui: { Button },
} = admin;
const url = (path) => adminUrl("marketing/" + path);

export function InsightSelect({
    options,
    empty = "No linked insight",
    ...props
}) {
    return (
        <select {...props}>
            <option value="">{empty}</option>
            {options.map((row) => (
                <option key={row.id} value={row.id}>
                    #{row.id} · {row.title}
                    {row.freshness !== "Current" ? ` (${row.freshness})` : ""}
                </option>
            ))}
        </select>
    );
}

export const VALIDITY = ["lifespan", "period_from", "period_to", "holds_while"];
const LIFESPANS = {
    Evergreen: ["Holds across periods", "Checked again every 12 months."],
    Periodical: [
        "Describes one period",
        "Checked again 3 months after the period ends. Newer data replaces it, and this stays as history.",
    ],
    Situational: [
        "Holds while something lasts",
        "Checked again every month.",
    ],
};
// Asks only for what the chosen type needs.
export function Validity({ values, errors = {}, onChange, name }) {
    const kind = values.lifespan;
    const input = (key, label, props) => (
        <label>
            {label} *
            <input
                name={key}
                required
                value={values[key] ?? ""}
                aria-invalid={!!errors[key]}
                onChange={(e) => onChange({ [key]: e.target.value })}
                {...props}
            />
            {errors[key] && <small className="me-error">{errors[key]}</small>}
        </label>
    );
    return (
        <fieldset className="me-validity me-wide">
            <legend>Type of knowledge *</legend>
            <div className="me-lifespans">
                {Object.entries(LIFESPANS).map(([key, [hint]]) => (
                    <label key={key}>
                        <input
                            type="radio"
                            name={name}
                            required
                            checked={kind === key}
                            onChange={() => onChange({ lifespan: key })}
                        />
                        <span>
                            <b>{key}</b>
                            <small>{hint}</small>
                        </span>
                    </label>
                ))}
            </div>
            {errors.lifespan && !kind && (
                <small className="me-error">{errors.lifespan}</small>
            )}
            {kind === "Periodical" && (
                <div className="me-grid">
                    {input("period_from", "Data from", { type: "date" })}
                    {input("period_to", "Data until", {
                        type: "date",
                        min: values.period_from || undefined,
                    })}
                </div>
            )}
            {kind === "Situational" &&
                input("holds_while", "True as long as", {
                    maxLength: 250,
                    placeholder: "e.g. Meta ads are paused",
                })}
            {kind && <small>{LIFESPANS[kind][1]}</small>}
        </fieldset>
    );
}
const day = (date) =>
    new Date(date + "T00:00").toLocaleDateString(undefined, {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
// "Periodical · 1 Aug 2026 – 30 Nov 2026"
export const validityText = (row) =>
    [
        row.lifespan,
        row.lifespan === "Periodical" &&
            row.period_from &&
            day(row.period_from) + " – " + day(row.period_to),
        row.lifespan === "Situational" &&
            row.holds_while &&
            "while: " + row.holds_while,
    ]
        .filter(Boolean)
        .join(" · ");

export function EditorialEditor({
    page,
    kind,
    record,
    insightOptions,
    requiredFields,
    strategyFields,
    Field,
    Header,
    Errors,
    close,
}) {
    const insight = kind === "insights";
    const f = useForm(record);
    const name = insight ? "insight" : "content idea";
    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                f.post(url(page + (record.id ? "/" + record.id : "")), {
                    onSuccess: close,
                });
            }}
        >
            <Header
                title={(record.id ? "Edit " : "New ") + name}
                detail={
                    insight
                        ? "Separate what you observed from what you recommend."
                        : "Plan the story and its audience. Saving a brief does not publish it."
                }
            >
                <Button type="button" variant="outline" onClick={close}>
                    Cancel
                </Button>
                <Button disabled={f.processing}>Save {name}</Button>
            </Header>
            <Errors form={f} />
            {Object.entries(strategyFields[kind]).map(([group, fields]) => (
                <section key={group}>
                    <h2>{group}</h2>
                    <div className="me-grid">
                        {fields.lifespan && (
                            <Validity
                                name="lifespan"
                                values={f.data}
                                errors={f.errors}
                                onChange={(next) =>
                                    f.setData({ ...f.data, ...next })
                                }
                            />
                        )}
                        {Object.entries(fields)
                            .filter(([key]) => !VALIDITY.includes(key))
                            .map(([key, [label, hint, type]]) =>
                                type === "insight" ? (
                                    <label key={key} className="me-wide">
                                        {label}
                                        <InsightSelect
                                            options={insightOptions.filter(
                                                (i) =>
                                                    !insight ||
                                                    i.id !== record.id,
                                            )}
                                            empty={
                                                insight
                                                    ? "Nothing, this is a new finding"
                                                    : undefined
                                            }
                                            value={f.data[key] ?? ""}
                                            onChange={(e) =>
                                                f.setData(
                                                    key,
                                                    e.target.value || null,
                                                )
                                            }
                                        />
                                        {insight && (
                                            <small>
                                                The older one moves to History
                                                and agents stop using it.
                                            </small>
                                        )}
                                    </label>
                                ) : (
                                    <Field
                                        key={key}
                                        form={f}
                                        name={key}
                                        label={
                                            key === "review_at"
                                                ? label + " (blank: set for you)"
                                                : label
                                        }
                                        placeholder={hint}
                                        required={requiredFields.includes(key)}
                                        wide={
                                            key === "title" || type === "area"
                                        }
                                        type={
                                            Array.isArray(type) ? "text" : type
                                        }
                                        options={
                                            Array.isArray(type)
                                                ? ["", ...type]
                                                : undefined
                                        }
                                    />
                                ),
                            )}
                    </div>
                </section>
            ))}
            <section>
                <ProfileLinks
                    references
                    links={f.data.links}
                    errors={f.errors}
                    onChange={(rows) => f.setData("links", rows)}
                />
                <AdditionalFields
                    rows={f.data.additional_fields}
                    errors={f.errors}
                    onChange={(rows) => f.setData("additional_fields", rows)}
                />
            </section>
            <div className="me-actions">
                <Button disabled={f.processing}>Save {name}</Button>
                <Button type="button" variant="outline" onClick={close}>
                    Cancel
                </Button>
            </div>
        </form>
    );
}

export function Editorial(props) {
    const {
        page,
        kind,
        edit,
        filters,
        records,
        insightOptions = [],
        statuses,
        Header,
        dueInsights,
        Pager,
    } = props;
    const insight = kind === "insights";
    const [record, setRecord] = React.useState(edit);
    const search = useForm({
        search: filters.search ?? "",
        status: filters.status ?? "",
        show: filters.show ?? "",
        insight_id: filters.insight_id ?? "",
    });
    const name = insight ? "insight" : "content idea";
    const close = () => {
        setRecord(null);
        if (edit) router.get(url(page));
    };
    const start = (data) => {
        setRecord(data);
        window.scrollTo(0, 0);
    };
    if (record) return <EditorialEditor {...props} record={record} close={close} />;
    const linked = insightOptions.find(
        (i) => i.id === Number(filters.insight_id),
    );
    const filtered = Object.values(filters).some(Boolean);
    return (
        <>
            <Header
                title={insight ? "Insights" : "Content ideas"}
                detail={
                    insight
                        ? "Track evidence, what it means for your business and what to test next."
                        : "Turn audience needs and research into briefs for your team."
                }
            >
                <Link className="me-link" href={url("reviews")}>
                    Agent reviews
                </Link>
                <Button
                    onClick={() =>
                        start({
                            status: statuses[0],
                            ...(linked ? { insight_id: linked.id } : {}),
                        })
                    }
                >
                    New {name}
                </Button>
            </Header>
            {insight && dueInsights > 0 && filters.show !== "due" && (
                <div className="me-notice me-heading">
                    <b>
                        {dueInsights}{" "}
                        {dueInsights === 1 ? "insight is" : "insights are"} due
                        for a check
                    </b>
                    <Link className="me-link" href={url("insights?show=due")}>
                        Check now →
                    </Link>
                </div>
            )}
            <section>
                <form
                    className="me-library-filter"
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(
                            url(page),
                            Object.fromEntries(
                                Object.entries(search.data).filter(
                                    ([, v]) => v,
                                ),
                            ),
                        );
                    }}
                >
                    <input
                        aria-label={"Search " + name + "s"}
                        type="search"
                        maxLength={150}
                        placeholder="Search titles, topics or notes"
                        value={search.data.search}
                        onChange={(e) =>
                            search.setData("search", e.target.value)
                        }
                    />
                    <select
                        aria-label="Filter by status"
                        value={search.data.status}
                        onChange={(e) =>
                            search.setData("status", e.target.value)
                        }
                    >
                        <option value="">All statuses</option>
                        {statuses.map((s) => (
                            <option key={s}>{s}</option>
                        ))}
                    </select>
                    {insight && (
                        <select
                            aria-label="Filter by freshness"
                            value={search.data.show}
                            onChange={(e) =>
                                search.setData("show", e.target.value)
                            }
                        >
                            <option value="">In use</option>
                            <option value="due">Due for a check</option>
                            <option value="history">History</option>
                            <option value="all">Everything</option>
                        </select>
                    )}
                    {!insight && (
                        <select
                            aria-label="Filter by insight"
                            value={search.data.insight_id}
                            onChange={(e) =>
                                search.setData("insight_id", e.target.value)
                            }
                        >
                            <option value="">All insights</option>
                            {insightOptions.map((i) => (
                                <option key={i.id} value={i.id}>
                                    {i.title}
                                </option>
                            ))}
                        </select>
                    )}
                    <Button variant="outline">Search</Button>
                    {filtered && (
                        <Link href={url(page)} className="me-link">
                            Reset
                        </Link>
                    )}
                </form>
                {!records.total ? (
                    <div className="me-library-empty">
                        <h2>
                            {filtered
                                ? "No matching records"
                                : insight
                                  ? "What changed for your customers?"
                                  : "What question should your next piece answer?"}
                        </h2>
                        <p>
                            {filtered
                                ? "Try a different topic or status."
                                : insight
                                  ? "Add a finding and its sources, or ask an agent to run gather_insights."
                                  : "Start with an insight, add a brief here or ask an agent to run content_ideation."}
                        </p>
                        {!filtered && (
                            <Link
                                className="me-link"
                                href={url(insight ? "business" : "insights")}
                            >
                                {insight
                                    ? "Review business profile"
                                    : "Browse insights"}{" "}
                                →
                            </Link>
                        )}
                    </div>
                ) : (
                    <small>
                        {records.total} {name}
                        {records.total === 1 ? "" : "s"}
                    </small>
                )}
                {records.data.map((row) => {
                    const source = insightOptions.find(
                        (i) => i.id === row.insight_id,
                    );
                    return (
                        <article key={row.id} className="me-library-item">
                            <div className="me-actions">
                                {row.status && (
                                    <span className="me-tag">{row.status}</span>
                                )}
                                {["Due for a check", "Replaced"].includes(
                                    row.freshness,
                                ) && (
                                    <span className="me-tag me-tag-warn">
                                        {row.freshness}
                                    </span>
                                )}
                                <small>
                                    {[
                                        "#" + row.id,
                                        row.topic,
                                        row.segment,
                                        insight &&
                                            row.confidence &&
                                            row.confidence + " confidence",
                                        row.channel,
                                        row.format,
                                        row.observed_on &&
                                            "Observed " + row.observed_on,
                                        row.target_date &&
                                            "Target " + row.target_date,
                                    ]
                                        .filter(Boolean)
                                        .join(" · ")}
                                </small>
                            </div>
                            <h2>{row.title}</h2>
                            <p>{row.finding || row.angle}</p>
                            {row.relevance && (
                                <p>
                                    <b>Why it matters </b>
                                    {row.relevance}
                                </p>
                            )}
                            {row.lifespan && (
                                <p>
                                    <b>Holds </b>
                                    {validityText(row)}
                                    {row.freshness === "Current" &&
                                        row.review_at &&
                                        " · check again " + day(row.review_at)}
                                    {row.freshness === "Due for a check" &&
                                        " · check was due " +
                                            day(row.review_at)}
                                </p>
                            )}
                            {row.successor && (
                                <Link
                                    href={url(
                                        "insights?edit=" + row.successor.id,
                                    )}
                                    className="me-link"
                                >
                                    Replaced by #{row.successor.id} ·{" "}
                                    {row.successor.title}
                                </Link>
                            )}
                            {source && (
                                <Link
                                    href={url("insights?edit=" + source.id)}
                                    className="me-link"
                                >
                                    Insight #{source.id} · {source.title}
                                </Link>
                            )}
                            {source && source.freshness !== "Current" && (
                                <p className="me-error">
                                    {
                                        {
                                            "Due for a check":
                                                "This insight is due for a check. Verify it before you publish.",
                                            Replaced:
                                                "This insight was replaced by newer data. Review the idea.",
                                            Archived:
                                                "This insight is archived. Review the idea.",
                                        }[source.freshness]
                                    }
                                </p>
                            )}
                            {row.links?.length > 0 && (
                                <details>
                                    <summary>
                                        {row.links.length} linked{" "}
                                        {row.links.length === 1
                                            ? "reference"
                                            : "references"}
                                    </summary>
                                    <SavedLinks links={row.links} />
                                </details>
                            )}
                            <div className="me-actions">
                                {row.freshness === "Due for a check" && (
                                    <>
                                        <Button
                                            onClick={() =>
                                                router.post(
                                                    url(
                                                        "insights/" +
                                                            row.id +
                                                            "/confirm",
                                                    ),
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Still true
                                        </Button>
                                        <Button
                                            variant="outline"
                                            onClick={() =>
                                                start({
                                                    supersedes_id: row.id,
                                                    title: row.title,
                                                    topic: row.topic,
                                                    segment: row.segment,
                                                    lifespan: row.lifespan,
                                                    holds_while:
                                                        row.holds_while,
                                                    status: statuses[0],
                                                })
                                            }
                                        >
                                            Replace with newer data
                                        </Button>
                                    </>
                                )}
                                <Button
                                    variant="outline"
                                    onClick={() => start(row)}
                                >
                                    View & edit
                                </Button>
                                {insight && (
                                    <>
                                        <Link
                                            className="me-link"
                                            href={url(
                                                "content-ideas?insight_id=" +
                                                    row.id +
                                                    "&create=1",
                                            )}
                                        >
                                            Create idea →
                                        </Link>
                                        <Link
                                            className="me-link"
                                            href={url(
                                                "content-ideas?insight_id=" +
                                                    row.id,
                                            )}
                                        >
                                            Related ideas
                                        </Link>
                                    </>
                                )}
                            </div>
                        </article>
                    );
                })}
                <Pager records={records} />
            </section>
        </>
    );
}
