import { admin } from "./admin-runtime.js";
const {
    React,
    inertia: { router, useForm, usePage },
    adminUrl,
    ui: { Button },
} = admin;
const { useState } = React;
const to = (path) => adminUrl("marketing/" + path);
const NAMES = { google: "Google", meta: "Meta" };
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
    views: "Views",
    interactions: "Interactions",
    profile_views: "Profile visits",
    average_daily_reach: "Reach per day",
    followers: "Followers",
};
// The same figure has another name elsewhere.
const NAMED = {
    meta_ads: {
        clicks: "Link clicks",
        conversions: "Results",
        cost_per_conversion: "Cost per result",
    },
    instagram: { clicks: "Website clicks" },
    facebook: { profile_views: "Page visits" },
};
const HINTS = {
    google_ads: "Conversions still come in for clicks of the last weeks.",
    meta_ads:
        "A result is what the campaign aims for, such as a chat, a lead or a click. Results still come in for the last weeks.",
    instagram: "Includes paid views of boosted posts.",
    facebook: "Includes paid views of boosted posts and ads.",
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
                    : good
                      ? "me-change-up"
                      : "me-change-down"
            }
        >
            {percent > 0 ? "+" : ""}
            {percent}%
        </small>
    );
}

function Posts({ posts }) {
    if (!posts.length) return <p>No posts found in the last 14 months.</p>;
    return (
        <ol className="me-ranking me-posts">
            {posts.map((post) => (
                <li key={post.id}>
                    <span>
                        {/^https:/.test(post.url ?? "") ? (
                            <a href={post.url} target="_blank" rel="noreferrer">
                                {post.text || "Post without text"}
                            </a>
                        ) : (
                            post.text || "Post without text"
                        )}
                        <small>
                            {day(post.published_at.slice(0, 10))} ·{" "}
                            {(post.type ?? "post").replace(/_/g, " ")}
                            {post.interactions !== null &&
                                " · " +
                                    number(post.interactions) +
                                    " interactions"}
                        </small>
                    </span>
                    <b>{show("views", post.views)}</b>
                    <small>views</small>
                </li>
            ))}
        </ol>
    );
}

function Source({ source, title }) {
    const { totals, lists = [], posts } = source;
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
                {source.data_to && (
                    <small>Data until {day(source.data_to)}</small>
                )}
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
                                <dt>
                                    {NAMED[source.service]?.[name] ??
                                        FIGURES[name]}
                                </dt>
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
                    {HINTS[source.service] && (
                        <small className="me-hint">
                            {HINTS[source.service]}
                        </small>
                    )}
                    {posts && (
                        <>
                            <h3>Latest posts</h3>
                            <Posts posts={posts} />
                        </>
                    )}
                    {lists.length > 0 && (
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
                    )}
                    {!list ? null : list.rows.length ? (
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
                                                {source.service === "meta_ads"
                                                    ? "results"
                                                    : "conversions"}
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

function Choose({ provider, options, sources, services, cancel }) {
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
            <h2>Choose what to follow from {NAMES[provider]}</h2>
            <p>
                One of each. The last 14 months are read once, then every
                morning.
            </p>
            {options.errors.map((error) => (
                <div role="alert" key={error}>
                    {error}
                </div>
            ))}
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(to("performance/" + provider + "/choose"));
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
                        <Button
                            type="button"
                            variant="outline"
                            onClick={cancel}
                        >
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
            to("google/" + path),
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

function ConnectMeta({ again }) {
    const form = useForm({ token: "" });
    return (
        <form
            className="me-token"
            onSubmit={(e) => {
                e.preventDefault();
                form.post(to("meta/connect"), {
                    onSuccess: () => form.reset(),
                });
            }}
        >
            <label>
                {again ? "New access token" : "Access token"}
                <input
                    type="password"
                    name="token"
                    autoComplete="off"
                    required
                    value={form.data.token}
                    onChange={(e) => form.setData("token", e.target.value)}
                />
                {form.errors.token && (
                    <small className="me-error">{form.errors.token}</small>
                )}
            </label>
            <Button type="submit" disabled={form.processing}>
                {form.processing ? "Checking…" : "Connect Meta"}
            </Button>
            <details open={!again}>
                <summary>How to get a token</summary>
                <ol>
                    <li>
                        Make sure the Instagram account is a Business or Creator
                        account and linked to your Facebook Page.
                    </li>
                    <li>
                        On{" "}
                        <a
                            href="https://developers.facebook.com/apps"
                            target="_blank"
                            rel="noreferrer"
                        >
                            Meta for Developers
                        </a>
                        , create an app in your business portfolio with these
                        use cases: Measure ad performance data with Marketing
                        API, Manage everything on your Page, Manage messaging &
                        content on Instagram.
                    </li>
                    <li>
                        In{" "}
                        <a
                            href="https://business.facebook.com/settings"
                            target="_blank"
                            rel="noreferrer"
                        >
                            Business settings
                        </a>{" "}
                        → System users, add a system user with the Employee
                        role. Assign the app, the ad account and the Page to it,
                        with access to view performance.
                    </li>
                    <li>
                        Generate a token for that app and tick these
                        permissions:
                        <pre>
                            {
                                "ads_read\npages_show_list\npages_read_engagement\nread_insights\ninstagram_basic\ninstagram_manage_insights"
                            }
                        </pre>
                    </li>
                </ol>
                <p>
                    The token is stored encrypted and not shown again. This app
                    only reads.
                </p>
            </details>
        </form>
    );
}

function Connection({ provider, connection, choosing, onChoose, children }) {
    const soon =
        connection.expires_on &&
        new Date(connection.expires_on) - Date.now() < 14 * 86400000;
    return (
        <section>
            <h2>{NAMES[provider]} connection</h2>
            <p>
                {{
                    service_account: "Service account: ",
                    oauth: "Google account: ",
                    token: "System user: ",
                }[connection.type] ?? ""}
                {connection.email}
                {connection.expires_on &&
                    ". The token works until " +
                        day(connection.expires_on.slice(0, 10)) +
                        "."}
            </p>
            {connection.missing && (
                <p className="me-error">
                    Permissions the token lacks: {connection.missing}. Without
                    them some figures stay empty.
                </p>
            )}
            {soon && !connection.error && (
                <div role="alert">
                    This token expires soon. Paste a new one to keep the daily
                    sync going.
                </div>
            )}
            {(soon || connection.missing) && !connection.error && children}
            <div className="me-actions">
                {!choosing && (
                    <Button variant="outline" onClick={onChoose}>
                        Change what is followed
                    </Button>
                )}
                <Disconnect provider={provider} />
            </div>
        </section>
    );
}

function Disconnect({ provider }) {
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
                form.post(to("performance/" + provider + "/disconnect"));
            }}
        >
            <h2>Disconnect {NAMES[provider]}?</h2>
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

const INTRO = {
    google: [
        "Connect Search Console, Analytics and Google Ads",
        "See which searches, sources and ads bring visitors. This app only reads. Google asks for more on Google Ads because it has no read-only permission for it.",
    ],
    meta: [
        "Connect Meta Ads, Instagram and Facebook",
        "See what ads cost and bring, and how posts perform. This app only reads.",
    ],
};

export function Performance(props) {
    const {
        connections,
        sources,
        services,
        providers,
        canConnect,
        options = {},
        Header,
    } = props;
    const { errors = {} } = usePage().props;
    const [busy, setBusy] = useState(false);
    const open = (query) => router.get(to("performance" + query));
    const connect = (provider, again) =>
        provider === "meta" ? (
            <ConnectMeta again={again} />
        ) : (
            <Connect {...props} again={again} />
        );
    const of = (provider) =>
        sources.filter((s) => providers[provider].includes(s.service));
    return (
        <>
            <Header
                title="Performance"
                detail="Search, website, ads and social media, read every morning. Agents use the same figures."
            >
                {canConnect && sources.length > 0 && (
                    <Button
                        variant="outline"
                        disabled={busy}
                        onClick={() =>
                            router.post(
                                to("performance/sync"),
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
            {Object.keys(providers).map((provider) => (
                <React.Fragment key={provider}>
                    {errors[provider] && (
                        <div role="alert">{errors[provider]}</div>
                    )}
                    {connections[provider]?.error && (
                        <div role="alert">
                            {connections[provider].error}
                            {canConnect && connect(provider, true)}
                        </div>
                    )}
                    {options[provider] && (
                        <Choose
                            provider={provider}
                            options={options[provider]}
                            sources={sources}
                            services={Object.fromEntries(
                                providers[provider].map((key) => [
                                    key,
                                    services[key],
                                ]),
                            )}
                            cancel={of(provider).length ? () => open("") : null}
                        />
                    )}
                </React.Fragment>
            ))}
            {sources.map((source) => (
                <Source
                    key={source.id}
                    source={source}
                    title={services[source.service]}
                />
            ))}
            {Object.keys(providers).map((provider) =>
                !connections[provider] ? (
                    <section key={provider}>
                        <h2>{INTRO[provider][0]}</h2>
                        <p>{INTRO[provider][1]}</p>
                        {canConnect ? (
                            connect(provider, false)
                        ) : (
                            <p>
                                Ask an administrator to connect{" "}
                                {NAMES[provider]}.
                            </p>
                        )}
                    </section>
                ) : (
                    canConnect && (
                        <Connection
                            key={provider}
                            provider={provider}
                            connection={connections[provider]}
                            choosing={!!options[provider]}
                            onChoose={() => open("?choose=" + provider)}
                        >
                            {provider === "meta" && <ConnectMeta again />}
                        </Connection>
                    )
                ),
            )}
        </>
    );
}
