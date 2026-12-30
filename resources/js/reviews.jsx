import { AdditionalFields, SavedFields } from "./additional-fields.jsx";
import {
    InsightSelect,
    VALIDITY,
    Validity,
    validityText,
} from "./editorial.jsx";
import { admin } from "./admin-runtime.js";
import { ProfileLinks, SavedLinks } from "./profile-links.jsx";
const {
    React,
    adminUrl,
    inertia: { Link, useForm },
    ui: { Button },
} = admin;
const reviewUrl = (suffix = "") => adminUrl("marketing/reviews" + suffix);
const labels = {
    business: "Business profile",
    prospects: "Prospect",
    competitors: "Competitor",
    campaigns: "Campaign",
    insights: "Insight",
    content_ideas: "Content idea",
};
const humanize = (key) =>
    key.replaceAll("_", " ").replace(/^./, (c) => c.toUpperCase());
const REASONS = {
    prospects: [
        "Wrong industry",
        "Too small for us",
        "Too big for us",
        "Wrong location",
        "Weak evidence",
        "Already in contact",
    ],
    competitors: [
        "Not a real competitor",
        "Different market",
        "Weak evidence",
        "Already known",
    ],
    content_ideas: [
        "Not our style",
        "Too generic",
        "Topic not relevant",
        "Too salesy",
        "Already covered",
    ],
    campaigns: [
        "Not our style",
        "Wrong audience",
        "Weak offer",
        "Not a priority now",
    ],
    other: [
        "Not relevant",
        "Weak evidence",
        "Already known",
        "Not a priority now",
    ],
};
// Three choices; only the chosen one asks for what it needs.
function Decision({ form, item }) {
    const [mode, setMode] = React.useState(null);
    const rejecting = mode === "rejected";
    const note = form.data.feedback;
    const send = (decision) => {
        form.transform((data) =>
            decision === "approved"
                ? { changes: data.changes, decision }
                : { feedback: data.feedback, decision },
        );
        form.post(reviewUrl("/" + item.id), { preserveScroll: true });
    };
    const choose = (next) => {
        form.clearErrors();
        form.setData("feedback", "");
        setMode(next);
    };
    const errors = Object.values(form.errors);
    return (
        <div className="me-decision">
            {errors.length > 0 && <div role="alert">{errors.join(" ")}</div>}
            {mode === null ? (
                <div className="me-choices">
                    <Button
                        disabled={form.processing}
                        onClick={() => send("approved")}
                    >
                        {form.processing
                            ? "Saving…"
                            : item.kind === "campaigns"
                              ? "Approve as draft"
                              : "Approve & save"}
                    </Button>
                    <Button
                        variant="outline"
                        disabled={form.processing}
                        onClick={() => choose("returned")}
                    >
                        Request changes
                    </Button>
                    <Button
                        variant="outline"
                        className="me-danger"
                        disabled={form.processing}
                        onClick={() => choose("rejected")}
                    >
                        Reject
                    </Button>
                </div>
            ) : (
                <form
                    className="me-answer"
                    onKeyDown={(e) => e.key === "Escape" && choose(null)}
                    onSubmit={(e) => {
                        e.preventDefault();
                        send(mode);
                    }}
                >
                    <h2>
                        {rejecting ? "Reject this proposal?" : "Request changes"}
                    </h2>
                    <p>
                        {rejecting
                            ? "Nothing is saved, and agents can't propose it again unless you move it back to pending. Your reason teaches them what you like."
                            : "The agent reads this and can send a new version."}
                    </p>
                    {rejecting && (
                        <div className="me-actions">
                            {(REASONS[item.kind] ?? REASONS.other).map((reason) => (
                                <button
                                    key={reason}
                                    type="button"
                                    className="me-chip"
                                    aria-pressed={note === reason}
                                    onClick={() =>
                                        form.setData(
                                            "feedback",
                                            note === reason ? "" : reason,
                                        )
                                    }
                                >
                                    {reason}
                                </button>
                            ))}
                        </div>
                    )}
                    <label>
                        {rejecting
                            ? "Reason (optional)"
                            : "What should change?"}
                        <textarea
                            rows={rejecting ? 2 : 3}
                            maxLength={3000}
                            autoFocus={!rejecting}
                            required={!rejecting}
                            placeholder={
                                rejecting
                                    ? "Pick one above, or say it in your own words"
                                    : "e.g. Add the source and date for this number"
                            }
                            value={note}
                            onChange={(e) =>
                                form.setData("feedback", e.target.value)
                            }
                        />
                    </label>
                    <div className="me-choices">
                        <Button
                            type="submit"
                            variant={rejecting ? "destructive" : "default"}
                            disabled={
                                form.processing || (!rejecting && !note.trim())
                            }
                        >
                            {form.processing
                                ? "Sending…"
                                : rejecting
                                  ? "Reject proposal"
                                  : "Send to agent"}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={form.processing}
                            onClick={() => choose(null)}
                        >
                            Cancel
                        </Button>
                    </div>
                </form>
            )}
        </div>
    );
}
function Reopen({ id }) {
    const form = useForm({});
    return (
        <>
            {form.errors.review && <div role="alert">{form.errors.review}</div>}
            <Button
                variant="outline"
                disabled={form.processing}
                onClick={() =>
                    form.post(reviewUrl("/" + id + "/reopen"), {
                        preserveScroll: true,
                    })
                }
            >
                Move back to pending
            </Button>
        </>
    );
}
function Proposal({ item, fields }) {
    const { insightOptions } = admin.inertia.usePage().props;
    const pending = item.status === "pending";
    const form = useForm({ changes: item.changes, feedback: "" });
    const specs = Object.assign({}, ...Object.values(fields[item.kind]));
    // Also when the agent left it out: an insight can't be saved without it.
    const validity =
        pending &&
        item.kind === "insights" &&
        (!item.original.lifespan ||
            VALIDITY.some((key) => key in item.changes));
    return (
        <details className="me-research me-review">
            <summary>
                <span className="me-tag">{labels[item.kind]}</span>{" "}
                {item.subject}
                <small>
                    #{item.id} · {Object.keys(item.changes).length} fields
                </small>
            </summary>
            <section>
                <p>
                    {item.agent} · {new Date(item.created_at).toLocaleString()}
                </p>
                <div className="me-notice">
                    <b>Reason and evidence</b>
                    <pre>{item.reason}</pre>
                </div>
                {item.kind === "prospects" &&
                    item.original.email &&
                    "email" in item.changes && (
                        <p>
                            Changing the email address clears the previous
                            opt-in.
                        </p>
                    )}
                {validity && (
                    <div className="me-change">
                        {item.original.lifespan && (
                            <div className="me-before">
                                <small>Previous</small>
                                <pre>{validityText(item.original)}</pre>
                            </div>
                        )}
                        <Validity
                            name={"lifespan-" + item.id}
                            values={{
                                ...item.original,
                                ...form.data.changes,
                            }}
                            errors={form.errors}
                            onChange={(next) =>
                                form.setData("changes", {
                                    ...form.data.changes,
                                    ...next,
                                })
                            }
                        />
                    </div>
                )}
                {Object.entries(item.changes).map(([key, proposed]) => {
                    if (validity && VALIDITY.includes(key)) return null;
                    if (key === "links" || key === "additional_fields") {
                        const saved = (rows) =>
                            key === "links" ? (
                                <SavedLinks links={rows} />
                            ) : (
                                <SavedFields rows={rows} />
                            );
                        const props = {
                            errors: form.errors,
                            onChange: (rows) =>
                                form.setData("changes", {
                                    ...form.data.changes,
                                    [key]: rows,
                                }),
                        };
                        return (
                            <div key={key} className="me-change">
                                {item.original[key]?.length > 0 && (
                                    <>
                                        <small>Previous</small>
                                        {saved(item.original[key])}
                                    </>
                                )}
                                {pending ? (
                                    key === "links" ? (
                                        <ProfileLinks
                                            references={[
                                                "insights",
                                                "content_ideas",
                                            ].includes(item.kind)}
                                            links={form.data.changes[key]}
                                            {...props}
                                        />
                                    ) : (
                                        <AdditionalFields
                                            rows={form.data.changes[key]}
                                            {...props}
                                        />
                                    )
                                ) : (
                                    <>
                                        <b>{humanize(key)}</b>
                                        <small>Proposed</small>
                                        {saved(proposed)}
                                        {item.approved && (
                                            <>
                                                <small>Approved</small>
                                                {saved(item.approved[key])}
                                            </>
                                        )}
                                    </>
                                )}
                            </div>
                        );
                    }
                    const [label, example, type] = specs[key] || [
                        humanize(key),
                    ];
                    const choices = Array.isArray(type)
                        ? type
                        : key === "stage"
                          ? ["New", "Researching", "Qualified"]
                          : item.kind === "campaigns" && key === "channel"
                            ? ["Email", "Ad"]
                            : null;
                    const props = {
                        value: form.data.changes[key] ?? "",
                        onChange: (e) =>
                            form.setData("changes", {
                                ...form.data.changes,
                                [key]: e.target.value,
                            }),
                        "aria-label": label,
                    };
                    return (
                        <div key={key} className="me-change">
                            <b>{label}</b>
                            {item.original[key] != null && (
                                <div className="me-before">
                                    <small>Previous</small>
                                    <pre>{item.original[key]}</pre>
                                </div>
                            )}
                            {pending ? (
                                type === "insight" ? (
                                    <InsightSelect
                                        options={insightOptions}
                                        empty={
                                            key === "supersedes_id"
                                                ? "Nothing, this is a new finding"
                                                : undefined
                                        }
                                        {...props}
                                    />
                                ) : choices ? (
                                    <select {...props}>
                                        {Array.isArray(type) && (
                                            <option value="">Select…</option>
                                        )}
                                        {choices.map((v) => (
                                            <option key={v}>{v}</option>
                                        ))}
                                    </select>
                                ) : (
                                    <textarea
                                        rows={Math.min(
                                            12,
                                            Math.max(
                                                2,
                                                Math.ceil(
                                                    String(proposed).length /
                                                        45,
                                                ),
                                            ),
                                        )}
                                        {...props}
                                    />
                                )
                            ) : (
                                <>
                                    <small>Proposed</small>
                                    <pre>{proposed ?? "Cleared"}</pre>
                                    {item.approved &&
                                        item.approved[key] !== proposed && (
                                            <>
                                                <small>Approved edit</small>
                                                <pre>
                                                    {item.approved[key] ??
                                                        "Cleared"}
                                                </pre>
                                            </>
                                        )}
                                </>
                            )}
                        </div>
                    );
                })}
                {pending ? (
                    <Decision form={form} item={item} />
                ) : (
                    <>
                        {item.feedback && (
                            <div className="me-verdict">
                                <b>
                                    {item.status === "rejected"
                                        ? "Why it was rejected"
                                        : "Feedback"}
                                </b>
                                <pre>{item.feedback}</pre>
                            </div>
                        )}
                        {item.status === "rejected" && (
                            <Reopen id={item.id} />
                        )}
                    </>
                )}
            </section>
        </details>
    );
}
export function Reviews({
    reviews,
    status,
    pendingReviews,
    strategyFields,
    endpoint,
}) {
    return (
        <>
            <header>
                <div>
                    <h1>Agent reviews</h1>
                    <p>
                        Check the evidence and edit proposed changes before
                        saving. Campaigns stay in draft.
                    </p>
                </div>
            </header>
            <div className="me-actions me-tabs">
                {["pending", "approved", "returned", "rejected"].map((s) => (
                    <Link
                        key={s}
                        className={s === status ? "me-action" : "me-outline"}
                        href={reviewUrl("?status=" + s)}
                    >
                        {humanize(s)} {s === "pending" && pendingReviews}
                    </Link>
                ))}
            </div>
            {!reviews.total && (
                <section>
                    <h2>
                        {status === "pending"
                            ? "Nothing waiting for review"
                            : "No " + status + " proposals"}
                    </h2>
                    <p>Agent proposals and your decisions appear here.</p>
                </section>
            )}
            {reviews.data.map((item) => (
                <Proposal
                    key={item.id + item.status}
                    item={item}
                    fields={strategyFields}
                />
            ))}
            {reviews.last_page > 1 && (
                <footer>
                    {reviews.prev_page_url && (
                        <Link href={reviews.prev_page_url}>Previous</Link>
                    )}
                    Page {reviews.current_page} of {reviews.last_page}
                    {reviews.next_page_url && (
                        <Link href={reviews.next_page_url}>Next</Link>
                    )}
                </footer>
            )}
            <details className="me-research">
                <summary>Connect an AI agent</summary>
                <section>
                    <p>
                        Use the marketing server with a dedicated agent account.
                        Keep tokens private.
                    </p>
                    <b>HTTP endpoint</b>
                    <pre>{endpoint}</pre>
                    <p>
                        Use a bearer token with AI access and marketing agent
                        permission. A hosted agent needs a reachable HTTPS
                        address.
                    </p>
                    <b>Local command</b>
                    <pre>php artisan mcp:start marketing</pre>
                    <p>
                        Run from this project with MARKETING_MCP_USER set to the
                        agent account. Start with marketing_docs and
                        marketing_context and ask the agent to read returned
                        reviews before proposing changes.
                    </p>
                </section>
            </details>
        </>
    );
}
