import { admin } from "./admin-runtime.js";
const {
    React,
    inertia: { router, useForm, usePage },
    adminUrl,
    ui: { Button },
} = admin;
const { useState } = React;
const google = (path) => adminUrl("marketing/google/" + path);
const number = (value) => Number(value ?? 0).toLocaleString();
const day = (date) =>
    new Date(date + "T00:00").toLocaleDateString(undefined, {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
const span = (period) => day(period.from) + " – " + day(period.to);
const FIGURES = {
    cost: "Cost",
    conversions: "Conversions",
    cost_per_click: "Cost per click",
    cost_per_conversion: "Cost per conversion",
    clicks: "Clicks",
    impressions: "Impressions",
    ctr_percent: "Click rate",
    average_position: "Average position",
    sessions: "Sessions",
    engaged_percent: "Engaged sessions",
    key_events: "Key events",
};
const show = (key, value, currency) => {
    if (value === null || value === undefined) return "–";
    if (key.startsWith("cost") && currency)
        return Number(value).toLocaleString(undefined, {
            style: "currency",
            currency,
            currencyDisplay: "narrowSymbol",
            maximumFractionDigits: value < 100 ? 2 : 0,
            minimumFractionDigits: 0,
        });
    return number(value) + (key.endsWith("_percent") ? "%" : "");
};

// Spending more is neither good nor bad by itself.
const LOWER_IS_BETTER = [
    "average_position",
    "cost_per_click",
    "cost_per_conversion",
];
function Change({ name, now, before }) {
    if (!before || now === null || now === undefined) return null;
    const percent = Math.round(((now - before) * 100) / before);
    const good = LOWER_IS_BETTER.includes(name) ? percent < 0 : percent > 0;
    return (
        <small
            className={
                percent === 0 || name === "cost"
                    ? ""
                    : good ? "me-change-up" : "me-change-down"
            }
        >
            {percent > 0 ? "+" : ""}
            {percent}%
        </small>
    );
}

function Source({ source, title }) {
    const { totals, lists = [] } = source;
    const [tab, setTab] = useState(0);
    const list = lists[tab];
    const key = list?.metric;
    const money = source.currency;
    return (
        <section className="me-source">
            <div className="me-heading">
                <div>
                    <h2>{title}</h2>
                    <small>{source.name}</small>
                </div>
                {source.data_to && <small>Data until {day(source.data_to)}</small>}
            </div>
            {source.error && <div role="alert">{source.error}</div>}
            {!totals && !source.error && (
                <p>The first figures are on their way. Reload in a minute.</p>
            )}
            {totals && (
                <>
                    <dl className="me-figures">
                        {Object.entries(totals.current).map(([name, value]) => (
                            <div key={name}>
                                <dt>{FIGURES[name]}</dt>
                                <dd>
                                    {show(name, value, money)}{" "}
                                    <Change
                                        name={name}
                                        now={value}
                                        before={totals.previous?.[name]}
                                    />
                                </dd>
                            </div>
                        ))}
                    </dl>
                    <small>
                        {span(source.period)}
                        {source.before &&
                            ", compared with " + span(source.before)}
                    </small>
                    <div className="me-actions me-source-tabs">
                        {lists.map(({ title }, i) => (
                            <button
                                key={title}
                                type="button"
                                className="me-chip"
                                aria-pressed={i === tab}
                                onClick={() => setTab(i)}
                            >
                                {title}
                            </button>
                        ))}
                    </div>
                    {source.service === "google_ads" && (
                        <small>
                            Conversions still come in for clicks of the last
                            weeks.
                        </small>
                    )}
                    {list.rows.length ? (
                        <ol className="me-ranking">
                            {list.rows.map((row) => (
                                <li key={row.label}>
                                    <span title={row.label}>
                                        {row.label || "(not set)"}
                                        {key === "cost" && (
                                            <small>
                                                {number(row.current.clicks)}{" "}
                                                clicks ·{" "}
                                                {number(
                                                    row.current.conversions,
                                                )}{" "}
                                                conversions
                                            </small>
                                        )}
                                    </span>
                                    <b>{show(key, row.current[key], money)}</b>
                                    <Change
                                        name={key}
                                        now={row.current[key]}
                                        before={row.previous?.[key]}
                                    />
                                </li>
                            ))}
                        </ol>
                    ) : (
                        <p>Nothing recorded in this period.</p>
                    )}
                </>
            )}
        </section>
    );
}

function Choose({ options, sources, services, cancel }) {
    const current = (service) =>
        sources.find((s) => s.service === service)?.external_id;
    const only = (service) =>
        options[service].length === 1 ? options[service][0].id : "";
    const form = useForm(
        Object.fromEntries(
            Object.keys(services).map((service) => [
                service,
                current(service) ?? only(service),
            ]),
        ),
    );
    return (
        <section>
            <h2>Choose what to follow</h2>
            <p>One of each. The last 14 months are read once, then every morning.</p>
            {options.errors.map((error) => (
                <div role="alert" key={error}>
                    {error}
                </div>
            ))}
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(google("choose"));
                }}
            >
                <div className="me-grid">
                    {Object.entries(services).map(([service, label]) => (
                        <label key={service}>
                            {label}
                            <select
                                name={service}
                                value={form.data[service]}
                                onChange={(e) =>
                                    form.setData(service, e.target.value)
                                }
                            >
                                <option value="">
                                    {options[service].length
                                        ? "Do not follow"
                                        : "Nothing found for this account"}
                                </option>
                                {options[service].map((o) => (
                                    <option key={o.id} value={o.id}>
                                        {o.name}
                                    </option>
                                ))}
                            </select>
                            {form.errors[service] && (
                                <small className="me-error">
                                    {form.errors[service]}
                                </small>
                            )}
                        </label>
                    ))}
                </div>
                <div className="me-actions">
                    <Button type="submit" disabled={form.processing}>
                        {form.processing ? "Saving…" : "Save and sync"}
                    </Button>
                    {cancel && (
                        <Button type="button" variant="outline" onClick={cancel}>
                            Cancel
                        </Button>
                    )}
                </div>
            </form>
        </section>
    );
}

function Connect({ oauthReady, serviceAccountReady, redirectUri, again }) {
    const [busy, setBusy] = useState(false);
    const post = (path) =>
        router.post(
            google(path),
            {},
            { onStart: () => setBusy(true), onFinish: () => setBusy(false) },
        );
    return (
        <>
            <div className="me-actions">
                {oauthReady && (
                    <Button disabled={busy} onClick={() => post("connect")}>
                        {again ? "Connect again" : "Connect Google"}
                    </Button>
                )}
                {serviceAccountReady && !again && (
                    <Button
                        variant={oauthReady ? "outline" : "default"}
                        disabled={busy}
                        onClick={() => post("service-account")}
                    >
                        Use this server's service account
                    </Button>
                )}
            </div>
            {!oauthReady && !again && (
                <div className="me-setup">
                    <b>To sign in with a Google account</b>
                    <p>
                        Create an OAuth client of type Web application in Google
                        Cloud with this redirect address, then put its client ID
                        and secret on the server.
                    </p>
                    <pre>{redirectUri}</pre>
                </div>
            )}
        </>
    );
}

function Disconnect() {
    const [asking, ask] = useState(false);
    const form = useForm({ erase: false });
    if (!asking)
        return (
            <Button variant="outline" onClick={() => ask(true)}>
                Disconnect
            </Button>
        );
    return (
        <form
            className="me-answer"
            onSubmit={(e) => {
                e.preventDefault();
                form.post(google("disconnect"));
            }}
        >
            <h2>Disconnect Google?</h2>
            <p>The daily sync stops and agents no longer see these figures.</p>
            <label className="me-check">
                <input
                    type="checkbox"
                    checked={form.data.erase}
                    onChange={(e) => form.setData("erase", e.target.checked)}
                />
                Also delete the figures stored here
            </label>
            <div className="me-choices">
                <Button
                    type="submit"
                    variant="destructive"
                    disabled={form.processing}
                >
                    Disconnect
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => ask(false)}
                >
                    Cancel
                </Button>
            </div>
        </form>
    );
}

export function Performance(props) {
    const { connection, sources, services, canConnect, options, Header } = props;
    const { errors = {} } = usePage().props;
    const [busy, setBusy] = useState(false);
    const open = (query) =>
        router.get(adminUrl("marketing/performance" + query));
    return (
        <>
            <Header
                title="Performance"
                detail="What Google measured, read every morning. Agents use the same figures."
            >
                {connection && canConnect && sources.length > 0 && (
                    <Button
                        variant="outline"
                        disabled={busy}
                        onClick={() =>
                            router.post(
                                google("sync"),
                                {},
                                {
                                    preserveScroll: true,
                                    onStart: () => setBusy(true),
                                    onFinish: () => setBusy(false),
                                },
                            )
                        }
                    >
                        {busy ? "Starting…" : "Sync now"}
                    </Button>
                )}
            </Header>
            {errors.google && <div role="alert">{errors.google}</div>}
            {connection?.error && (
                <div role="alert">
                    {connection.error}
                    {canConnect && <Connect {...props} again />}
                </div>
            )}
            {!connection && (
                <section>
                    <h2>Connect Search Console, Analytics and Google Ads</h2>
                    <p>
                        See which searches, sources and ads bring visitors, and
                        let agents compare periods with real figures. This app
                        only reads. Google asks for more on Google Ads because
                        it has no read-only permission for it.
                    </p>
                    {canConnect ? (
                        <Connect {...props} />
                    ) : (
                        <p>Ask an administrator to connect Google.</p>
                    )}
                </section>
            )}
            {options && (
                <Choose
                    options={options}
                    sources={sources}
                    services={services}
                    cancel={sources.length ? () => open("") : null}
                />
            )}
            {sources.map((source) => (
                <Source
                    key={source.id}
                    source={source}
                    title={services[source.service]}
                />
            ))}
            {connection && canConnect && (
                <section>
                    <h2>Connection</h2>
                    <p>
                        {connection.type === "service_account"
                            ? "Service account: "
                            : "Google account: "}
                        {connection.email}
                    </p>
                    <div className="me-actions">
                        {!options && (
                            <Button
                                variant="outline"
                                onClick={() => open("?choose=1")}
                            >
                                Change what is followed
                            </Button>
                        )}
                        <Disconnect />
                    </div>
                </section>
            )}
        </>
    );
}
