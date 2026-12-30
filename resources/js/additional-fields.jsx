import { admin } from "./admin-runtime.js";
import { OpenLink } from "./profile-links.jsx";
const {
    React,
    inertia: { usePage },
} = admin;

export function AdditionalFields({ rows, onChange, errors = {} }) {
    const { additionalLimit, additionalTypes } = usePage().props;
    const list = rows ?? [];
    const update = (i, key, value) =>
        onChange(
            list.map((row, n) => (i === n ? { ...row, [key]: value } : row)),
        );
    return (
        <div className="me-wide me-links">
            <div className="me-heading">
                <div>
                    <b>Additional fields</b>
                    <p>
                        Capture details that don’t fit elsewhere, such as a
                        booking platform or a seasonal trend.
                    </p>
                </div>
                <small>
                    {list.length} / {additionalLimit}
                </small>
            </div>
            {errors.additional_fields && (
                <small className="me-error">{errors.additional_fields}</small>
            )}
            {list.map((row, i) => (
                <div className="me-extra" key={i}>
                    <label>
                        Field name
                        <input
                            required
                            maxLength={100}
                            placeholder="Booking platform"
                            value={row.label}
                            onChange={(e) => update(i, "label", e.target.value)}
                        />
                    </label>
                    <label>
                        Type
                        <select
                            value={row.type ?? "Note"}
                            onChange={(e) => update(i, "type", e.target.value)}
                        >
                            {additionalTypes.map((t) => (
                                <option key={t}>{t}</option>
                            ))}
                        </select>
                    </label>
                    <label className="me-wide">
                        Value
                        <textarea
                            required
                            rows={2}
                            maxLength={2000}
                            placeholder="What did you find? Include dates or units where relevant."
                            value={row.value}
                            onChange={(e) => update(i, "value", e.target.value)}
                        />
                    </label>
                    <label>
                        Source URL (optional)
                        <input
                            type="url"
                            maxLength={2048}
                            placeholder="https://"
                            value={row.source_url ?? ""}
                            onChange={(e) =>
                                update(i, "source_url", e.target.value)
                            }
                        />
                    </label>
                    <div className="me-actions">
                        <OpenLink url={row.source_url}>Open source</OpenLink>
                        <button
                            type="button"
                            aria-label={"Remove additional field " + (i + 1)}
                            onClick={() =>
                                onChange(list.filter((_, n) => n !== i))
                            }
                        >
                            Remove
                        </button>
                    </div>
                    {Object.entries(errors)
                        .filter(([key]) =>
                            key.startsWith("additional_fields." + i + "."),
                        )
                        .map(([key, msg]) => (
                            <small key={key} className="me-wide me-error">
                                {msg}
                            </small>
                        ))}
                </div>
            ))}
            {!list.length && onChange && <p>No additional fields</p>}
            {list.length < additionalLimit && (
                <div className="me-actions">
                    <button
                        type="button"
                        className="me-outline"
                        onClick={() =>
                            onChange([
                                ...list,
                                { label: "", value: "", type: "Note" },
                            ])
                        }
                    >
                        + Add field
                    </button>
                </div>
            )}
        </div>
    );
}

export function SavedFields({ rows }) {
    return rows?.length ? (
        <ul>
            {rows.map((row, i) => (
                <li key={i} className="me-saved-field">
                    <b>{row.label}</b> · {row.type ?? "Note"}
                    <div>{row.value}</div>
                    <OpenLink url={row.source_url}>{row.source_url}</OpenLink>
                </li>
            ))}
        </ul>
    ) : (
        <p>No additional fields</p>
    );
}
