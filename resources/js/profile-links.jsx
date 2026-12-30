import { admin } from "./admin-runtime.js";
const {
    React,
    inertia: { usePage },
} = admin;
export function OpenLink({ url, children }) {
    try {
        const address = new URL(url);
        if (["http:", "https:"].includes(address.protocol))
            return (
                <a
                    className="me-link"
                    href={address.href}
                    target="_blank"
                    rel="noopener noreferrer"
                    title={address.href}
                >
                    {children} ↗
                </a>
            );
    } catch {}
    return null;
}
export function SavedLinks({ links }) {
    return links?.length ? (
        <ul>
            {links.map(({ type, url, label }, i) => (
                <li key={i}>
                    {type} · {label && label + " · "}
                    <OpenLink url={url}>{url}</OpenLink>
                </li>
            ))}
        </ul>
    ) : (
        <p>No additional links</p>
    );
}
export function ProfileLinks({
    links,
    onChange,
    errors = {},
    primary,
    references = false,
}) {
    const { linkTypes, linkLimit, referenceTypes } = usePage().props;
    const list = links || [];
    const add = (type) => onChange([...list, { type, url: "", label: "" }]);
    const change = (i, key, value) =>
        onChange(
            list.map((row, index) =>
                index === i ? { ...row, [key]: value } : row,
            ),
        );
    return (
        <div className="me-wide me-links">
            <div className="me-heading">
                <div>
                    <b>
                        {references
                            ? "Sources & documents"
                            : "Websites & profiles"}
                    </b>
                    <p>
                        {references
                            ? "Link evidence, working documents or creative assets. Each file keeps its own access settings."
                            : "Add regional sites, social accounts, business listings or other useful pages."}
                    </p>
                </div>
                <OpenLink url={primary}>Open primary site</OpenLink>
            </div>
            {list.map((row, i) => (
                <div key={i} className="me-link-row">
                    <label>
                        Type
                        <select
                            aria-label={"Link type " + (i + 1)}
                            value={row.type}
                            onChange={(e) => change(i, "type", e.target.value)}
                        >
                            {(references ? referenceTypes : linkTypes).map(
                                (t) => (
                                    <option key={t}>{t}</option>
                                ),
                            )}
                        </select>
                    </label>
                    <label>
                        URL
                        <input
                            type="url"
                            required
                            maxLength={2048}
                            value={row.url}
                            placeholder="https://"
                            onChange={(e) => change(i, "url", e.target.value)}
                        />
                    </label>
                    <label>
                        Label (optional)
                        <input
                            maxLength={100}
                            value={row.label || ""}
                            placeholder={
                                references
                                    ? "e.g. Interview notes"
                                    : "e.g. Jakarta branch"
                            }
                            onChange={(e) => change(i, "label", e.target.value)}
                        />
                    </label>
                    <div className="me-actions">
                        <OpenLink url={row.url}>Open</OpenLink>
                        <button
                            type="button"
                            aria-label={"Remove link " + (i + 1)}
                            onClick={() =>
                                onChange(list.filter((_, n) => n !== i))
                            }
                        >
                            Remove
                        </button>
                    </div>
                    {Object.entries(errors)
                        .filter(([key]) => key.startsWith("links." + i + "."))
                        .map(([key, msg]) => (
                            <small key={key} className="me-wide me-error">
                                {msg}
                            </small>
                        ))}
                </div>
            ))}
            {list.length < linkLimit && (
                <div className="me-actions">
                    {(references
                        ? [
                              ["Source", "Source"],
                              ["Document", "Document"],
                              ["Reference", "Reference"],
                              ["Asset", "Asset"],
                          ]
                        : [
                              ["Website", "Website"],
                              ["Instagram", "Social profile"],
                              [
                                  "Google Business Profile",
                                  "Google Business Profile",
                              ],
                              ["Other", "Other link"],
                          ]
                    ).map(([value, text]) => (
                        <button
                            key={value}
                            type="button"
                            className="me-outline"
                            onClick={() => add(value)}
                        >
                            + {text}
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}
