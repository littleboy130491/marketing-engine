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

export function InsightSelect({ options, ...props }) {
    return (
        <select {...props}>
            <option value="">No linked insight</option>
            {options.map((row) => (
                <option key={row.id} value={row.id}>
                    #{row.id} · {row.title}
                </option>
            ))}
        </select>
    );
}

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
                        {Object.entries(fields).map(
                            ([key, [label, hint, type]]) =>
                                type === "insight" ? (
                                    <label key={key} className="me-wide">
                                        {label}
                                        <InsightSelect
                                            options={insightOptions}
                                            value={f.data.insight_id ?? ""}
                                            onChange={(e) =>
                                                f.setData(
                                                    "insight_id",
                                                    e.target.value || null,
                                                )
                                            }
                                        />
                                    </label>
                                ) : (
                                    <Field
                                        key={key}
                                        form={f}
                                        name={key}
                                        label={label}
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
        Pager,
    } = props;
    const insight = kind === "insights";
    const [record, setRecord] = React.useState(edit);
    const search = useForm({
        search: filters.search ?? "",
        status: filters.status ?? "",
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
                            {source && (
                                <Link
                                    href={url("insights?edit=" + source.id)}
                                    className="me-link"
                                >
                                    Insight #{source.id} · {source.title}
                                </Link>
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
