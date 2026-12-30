// resources/js/admin-runtime.js
var { modules, registerPage, adminUrl } = window.Sunrice;
var admin = {
  React: modules.react,
  inertia: modules["@inertiajs/react"],
  ui: modules["@imajiner/admin-sdk/ui"],
  registerPage,
  adminUrl
};

// resources/js/profile-links.jsx
var {
  React,
  inertia: { usePage }
} = admin;
function OpenLink({ url: url3, children }) {
  try {
    const address = new URL(url3);
    if (["http:", "https:"].includes(address.protocol))
      return /* @__PURE__ */ React.createElement(
        "a",
        {
          className: "me-link",
          href: address.href,
          target: "_blank",
          rel: "noopener noreferrer",
          title: address.href
        },
        children,
        " \u2197"
      );
  } catch {
  }
  return null;
}
function SavedLinks({ links }) {
  return links?.length ? /* @__PURE__ */ React.createElement("ul", null, links.map(({ type, url: url3, label }, i) => /* @__PURE__ */ React.createElement("li", { key: i }, type, " \xB7 ", label && label + " \xB7 ", /* @__PURE__ */ React.createElement(OpenLink, { url: url3 }, url3)))) : /* @__PURE__ */ React.createElement("p", null, "No additional links");
}
function ProfileLinks({
  links,
  onChange,
  errors = {},
  primary,
  references = false
}) {
  const { linkTypes, linkLimit, referenceTypes } = usePage().props;
  const list = links || [];
  const add = (type) => onChange([...list, { type, url: "", label: "" }]);
  const change = (i, key, value) => onChange(
    list.map(
      (row, index) => index === i ? { ...row, [key]: value } : row
    )
  );
  return /* @__PURE__ */ React.createElement("div", { className: "me-wide me-links" }, /* @__PURE__ */ React.createElement("div", { className: "me-heading" }, /* @__PURE__ */ React.createElement("div", null, /* @__PURE__ */ React.createElement("b", null, references ? "Sources & documents" : "Websites & profiles"), /* @__PURE__ */ React.createElement("p", null, references ? "Link evidence, working documents or creative assets. Each file keeps its own access settings." : "Add regional sites, social accounts, business listings or other useful pages.")), /* @__PURE__ */ React.createElement(OpenLink, { url: primary }, "Open primary site")), list.map((row, i) => /* @__PURE__ */ React.createElement("div", { key: i, className: "me-link-row" }, /* @__PURE__ */ React.createElement("label", null, "Type", /* @__PURE__ */ React.createElement(
    "select",
    {
      "aria-label": "Link type " + (i + 1),
      value: row.type,
      onChange: (e) => change(i, "type", e.target.value)
    },
    (references ? referenceTypes : linkTypes).map(
      (t) => /* @__PURE__ */ React.createElement("option", { key: t }, t)
    )
  )), /* @__PURE__ */ React.createElement("label", null, "URL", /* @__PURE__ */ React.createElement(
    "input",
    {
      type: "url",
      required: true,
      maxLength: 2048,
      value: row.url,
      placeholder: "https://",
      onChange: (e) => change(i, "url", e.target.value)
    }
  )), /* @__PURE__ */ React.createElement("label", null, "Label (optional)", /* @__PURE__ */ React.createElement(
    "input",
    {
      maxLength: 100,
      value: row.label || "",
      placeholder: references ? "e.g. Interview notes" : "e.g. Jakarta branch",
      onChange: (e) => change(i, "label", e.target.value)
    }
  )), /* @__PURE__ */ React.createElement("div", { className: "me-actions" }, /* @__PURE__ */ React.createElement(OpenLink, { url: row.url }, "Open"), /* @__PURE__ */ React.createElement(
    "button",
    {
      type: "button",
      "aria-label": "Remove link " + (i + 1),
      onClick: () => onChange(list.filter((_, n) => n !== i))
    },
    "Remove"
  )), Object.entries(errors).filter(([key]) => key.startsWith("links." + i + ".")).map(([key, msg]) => /* @__PURE__ */ React.createElement("small", { key, className: "me-wide me-error" }, msg)))), list.length < linkLimit && /* @__PURE__ */ React.createElement("div", { className: "me-actions" }, (references ? [
    ["Source", "Source"],
    ["Document", "Document"],
    ["Reference", "Reference"],
    ["Asset", "Asset"]
  ] : [
    ["Website", "Website"],
    ["Instagram", "Social profile"],
    [
      "Google Business Profile",
      "Google Business Profile"
    ],
    ["Other", "Other link"]
  ]).map(([value, text]) => /* @__PURE__ */ React.createElement(
    "button",
    {
      key: value,
      type: "button",
      className: "me-outline",
      onClick: () => add(value)
    },
    "+ ",
    text
  ))));
}

// resources/js/additional-fields.jsx
var {
  React: React2,
  inertia: { usePage: usePage2 }
} = admin;
function AdditionalFields({ rows, onChange, errors = {} }) {
  const { additionalLimit, additionalTypes } = usePage2().props;
  const list = rows ?? [];
  const update = (i, key, value) => onChange(
    list.map((row, n) => i === n ? { ...row, [key]: value } : row)
  );
  return /* @__PURE__ */ React2.createElement("div", { className: "me-wide me-links" }, /* @__PURE__ */ React2.createElement("div", { className: "me-heading" }, /* @__PURE__ */ React2.createElement("div", null, /* @__PURE__ */ React2.createElement("b", null, "Additional fields"), /* @__PURE__ */ React2.createElement("p", null, "Capture details that don\u2019t fit elsewhere, such as a booking platform or a seasonal trend.")), /* @__PURE__ */ React2.createElement("small", null, list.length, " / ", additionalLimit)), errors.additional_fields && /* @__PURE__ */ React2.createElement("small", { className: "me-error" }, errors.additional_fields), list.map((row, i) => /* @__PURE__ */ React2.createElement("div", { className: "me-extra", key: i }, /* @__PURE__ */ React2.createElement("label", null, "Field name", /* @__PURE__ */ React2.createElement(
    "input",
    {
      required: true,
      maxLength: 100,
      placeholder: "Booking platform",
      value: row.label,
      onChange: (e) => update(i, "label", e.target.value)
    }
  )), /* @__PURE__ */ React2.createElement("label", null, "Type", /* @__PURE__ */ React2.createElement(
    "select",
    {
      value: row.type ?? "Note",
      onChange: (e) => update(i, "type", e.target.value)
    },
    additionalTypes.map((t) => /* @__PURE__ */ React2.createElement("option", { key: t }, t))
  )), /* @__PURE__ */ React2.createElement("label", { className: "me-wide" }, "Value", /* @__PURE__ */ React2.createElement(
    "textarea",
    {
      required: true,
      rows: 2,
      maxLength: 2e3,
      placeholder: "What did you find? Include dates or units where relevant.",
      value: row.value,
      onChange: (e) => update(i, "value", e.target.value)
    }
  )), /* @__PURE__ */ React2.createElement("label", null, "Source URL (optional)", /* @__PURE__ */ React2.createElement(
    "input",
    {
      type: "url",
      maxLength: 2048,
      placeholder: "https://",
      value: row.source_url ?? "",
      onChange: (e) => update(i, "source_url", e.target.value)
    }
  )), /* @__PURE__ */ React2.createElement("div", { className: "me-actions" }, /* @__PURE__ */ React2.createElement(OpenLink, { url: row.source_url }, "Open source"), /* @__PURE__ */ React2.createElement(
    "button",
    {
      type: "button",
      "aria-label": "Remove additional field " + (i + 1),
      onClick: () => onChange(list.filter((_, n) => n !== i))
    },
    "Remove"
  )), Object.entries(errors).filter(
    ([key]) => key.startsWith("additional_fields." + i + ".")
  ).map(([key, msg]) => /* @__PURE__ */ React2.createElement("small", { key, className: "me-wide me-error" }, msg)))), !list.length && onChange && /* @__PURE__ */ React2.createElement("p", null, "No additional fields"), list.length < additionalLimit && /* @__PURE__ */ React2.createElement("div", { className: "me-actions" }, /* @__PURE__ */ React2.createElement(
    "button",
    {
      type: "button",
      className: "me-outline",
      onClick: () => onChange([
        ...list,
        { label: "", value: "", type: "Note" }
      ])
    },
    "+ Add field"
  )));
}
function SavedFields({ rows }) {
  return rows?.length ? /* @__PURE__ */ React2.createElement("ul", null, rows.map((row, i) => /* @__PURE__ */ React2.createElement("li", { key: i, className: "me-saved-field" }, /* @__PURE__ */ React2.createElement("b", null, row.label), " \xB7 ", row.type ?? "Note", /* @__PURE__ */ React2.createElement("div", null, row.value), /* @__PURE__ */ React2.createElement(OpenLink, { url: row.source_url }, row.source_url)))) : /* @__PURE__ */ React2.createElement("p", null, "No additional fields");
}

// resources/js/editorial.jsx
var {
  React: React3,
  adminUrl: adminUrl2,
  inertia: { Link, useForm, router },
  ui: { Button }
} = admin;
var url = (path) => adminUrl2("marketing/" + path);
function InsightSelect({
  options,
  empty = "No linked insight",
  ...props
}) {
  return /* @__PURE__ */ React3.createElement("select", { ...props }, /* @__PURE__ */ React3.createElement("option", { value: "" }, empty), options.map((row) => /* @__PURE__ */ React3.createElement("option", { key: row.id, value: row.id }, "#", row.id, " \xB7 ", row.title, row.freshness !== "Current" ? ` (${row.freshness})` : "")));
}
var VALIDITY = ["lifespan", "period_from", "period_to", "holds_while"];
var LIFESPANS = {
  Evergreen: ["Holds across periods", "Checked again every 12 months."],
  Periodical: [
    "Describes one period",
    "Checked again 3 months after the period ends. Newer data replaces it, and this stays as history."
  ],
  Situational: [
    "Holds while something lasts",
    "Checked again every month."
  ]
};
function Validity({ values, errors = {}, onChange, name }) {
  const kind = values.lifespan;
  const input = (key, label, props) => /* @__PURE__ */ React3.createElement("label", null, label, " *", /* @__PURE__ */ React3.createElement(
    "input",
    {
      name: key,
      required: true,
      value: values[key] ?? "",
      "aria-invalid": !!errors[key],
      onChange: (e) => onChange({ [key]: e.target.value }),
      ...props
    }
  ), errors[key] && /* @__PURE__ */ React3.createElement("small", { className: "me-error" }, errors[key]));
  return /* @__PURE__ */ React3.createElement("fieldset", { className: "me-validity me-wide" }, /* @__PURE__ */ React3.createElement("legend", null, "Type of knowledge *"), /* @__PURE__ */ React3.createElement("div", { className: "me-lifespans" }, Object.entries(LIFESPANS).map(([key, [hint]]) => /* @__PURE__ */ React3.createElement("label", { key }, /* @__PURE__ */ React3.createElement(
    "input",
    {
      type: "radio",
      name,
      required: true,
      checked: kind === key,
      onChange: () => onChange({ lifespan: key })
    }
  ), /* @__PURE__ */ React3.createElement("span", null, /* @__PURE__ */ React3.createElement("b", null, key), /* @__PURE__ */ React3.createElement("small", null, hint))))), errors.lifespan && !kind && /* @__PURE__ */ React3.createElement("small", { className: "me-error" }, errors.lifespan), kind === "Periodical" && /* @__PURE__ */ React3.createElement("div", { className: "me-grid" }, input("period_from", "Data from", { type: "date" }), input("period_to", "Data until", {
    type: "date",
    min: values.period_from || void 0
  })), kind === "Situational" && input("holds_while", "True as long as", {
    maxLength: 250,
    placeholder: "e.g. Meta ads are paused"
  }), kind && /* @__PURE__ */ React3.createElement("small", null, LIFESPANS[kind][1]));
}
var day = (date) => (/* @__PURE__ */ new Date(date + "T00:00")).toLocaleDateString(void 0, {
  day: "numeric",
  month: "short",
  year: "numeric"
});
var validityText = (row) => [
  row.lifespan,
  row.lifespan === "Periodical" && row.period_from && day(row.period_from) + " \u2013 " + day(row.period_to),
  row.lifespan === "Situational" && row.holds_while && "while: " + row.holds_while
].filter(Boolean).join(" \xB7 ");
function EditorialEditor({
  page,
  kind,
  record,
  insightOptions,
  requiredFields,
  strategyFields,
  Field: Field2,
  Header: Header2,
  Errors: Errors2,
  close
}) {
  const insight = kind === "insights";
  const f = useForm(record);
  const name = insight ? "insight" : "content idea";
  return /* @__PURE__ */ React3.createElement(
    "form",
    {
      onSubmit: (e) => {
        e.preventDefault();
        f.post(url(page + (record.id ? "/" + record.id : "")), {
          onSuccess: close
        });
      }
    },
    /* @__PURE__ */ React3.createElement(
      Header2,
      {
        title: (record.id ? "Edit " : "New ") + name,
        detail: insight ? "Separate what you observed from what you recommend." : "Plan the story and its audience. Saving a brief does not publish it."
      },
      /* @__PURE__ */ React3.createElement(Button, { type: "button", variant: "outline", onClick: close }, "Cancel"),
      /* @__PURE__ */ React3.createElement(Button, { disabled: f.processing }, "Save ", name)
    ),
    /* @__PURE__ */ React3.createElement(Errors2, { form: f }),
    Object.entries(strategyFields[kind]).map(([group, fields]) => /* @__PURE__ */ React3.createElement("section", { key: group }, /* @__PURE__ */ React3.createElement("h2", null, group), /* @__PURE__ */ React3.createElement("div", { className: "me-grid" }, fields.lifespan && /* @__PURE__ */ React3.createElement(
      Validity,
      {
        name: "lifespan",
        values: f.data,
        errors: f.errors,
        onChange: (next) => f.setData({ ...f.data, ...next })
      }
    ), Object.entries(fields).filter(([key]) => !VALIDITY.includes(key)).map(
      ([key, [label, hint, type]]) => type === "insight" ? /* @__PURE__ */ React3.createElement("label", { key, className: "me-wide" }, label, /* @__PURE__ */ React3.createElement(
        InsightSelect,
        {
          options: insightOptions.filter(
            (i) => !insight || i.id !== record.id
          ),
          empty: insight ? "Nothing, this is a new finding" : void 0,
          value: f.data[key] ?? "",
          onChange: (e) => f.setData(
            key,
            e.target.value || null
          )
        }
      ), insight && /* @__PURE__ */ React3.createElement("small", null, "The older one moves to History and agents stop using it.")) : /* @__PURE__ */ React3.createElement(
        Field2,
        {
          key,
          form: f,
          name: key,
          label: key === "review_at" ? label + " (blank: set for you)" : label,
          placeholder: hint,
          required: requiredFields.includes(key),
          wide: key === "title" || type === "area",
          type: Array.isArray(type) ? "text" : type,
          options: Array.isArray(type) ? ["", ...type] : void 0
        }
      )
    )))),
    /* @__PURE__ */ React3.createElement("section", null, /* @__PURE__ */ React3.createElement(
      ProfileLinks,
      {
        references: true,
        links: f.data.links,
        errors: f.errors,
        onChange: (rows) => f.setData("links", rows)
      }
    ), /* @__PURE__ */ React3.createElement(
      AdditionalFields,
      {
        rows: f.data.additional_fields,
        errors: f.errors,
        onChange: (rows) => f.setData("additional_fields", rows)
      }
    )),
    /* @__PURE__ */ React3.createElement("div", { className: "me-actions" }, /* @__PURE__ */ React3.createElement(Button, { disabled: f.processing }, "Save ", name), /* @__PURE__ */ React3.createElement(Button, { type: "button", variant: "outline", onClick: close }, "Cancel"))
  );
}
function Editorial(props) {
  const {
    page,
    kind,
    edit,
    filters,
    records,
    insightOptions = [],
    statuses,
    Header: Header2,
    dueInsights,
    Pager: Pager2
  } = props;
  const insight = kind === "insights";
  const [record, setRecord] = React3.useState(edit);
  const search = useForm({
    search: filters.search ?? "",
    status: filters.status ?? "",
    show: filters.show ?? "",
    insight_id: filters.insight_id ?? ""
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
  if (record) return /* @__PURE__ */ React3.createElement(EditorialEditor, { ...props, record, close });
  const linked = insightOptions.find(
    (i) => i.id === Number(filters.insight_id)
  );
  const filtered = Object.values(filters).some(Boolean);
  return /* @__PURE__ */ React3.createElement(React3.Fragment, null, /* @__PURE__ */ React3.createElement(
    Header2,
    {
      title: insight ? "Insights" : "Content ideas",
      detail: insight ? "Track evidence, what it means for your business and what to test next." : "Turn audience needs and research into briefs for your team."
    },
    /* @__PURE__ */ React3.createElement(Link, { className: "me-link", href: url("reviews") }, "Agent reviews"),
    /* @__PURE__ */ React3.createElement(
      Button,
      {
        onClick: () => start({
          status: statuses[0],
          ...linked ? { insight_id: linked.id } : {}
        })
      },
      "New ",
      name
    )
  ), insight && dueInsights > 0 && filters.show !== "due" && /* @__PURE__ */ React3.createElement("div", { className: "me-notice me-heading" }, /* @__PURE__ */ React3.createElement("b", null, dueInsights, " ", dueInsights === 1 ? "insight is" : "insights are", " due for a check"), /* @__PURE__ */ React3.createElement(Link, { className: "me-link", href: url("insights?show=due") }, "Check now \u2192")), /* @__PURE__ */ React3.createElement("section", null, /* @__PURE__ */ React3.createElement(
    "form",
    {
      className: "me-library-filter",
      onSubmit: (e) => {
        e.preventDefault();
        router.get(
          url(page),
          Object.fromEntries(
            Object.entries(search.data).filter(
              ([, v]) => v
            )
          )
        );
      }
    },
    /* @__PURE__ */ React3.createElement(
      "input",
      {
        "aria-label": "Search " + name + "s",
        type: "search",
        maxLength: 150,
        placeholder: "Search titles, topics or notes",
        value: search.data.search,
        onChange: (e) => search.setData("search", e.target.value)
      }
    ),
    /* @__PURE__ */ React3.createElement(
      "select",
      {
        "aria-label": "Filter by status",
        value: search.data.status,
        onChange: (e) => search.setData("status", e.target.value)
      },
      /* @__PURE__ */ React3.createElement("option", { value: "" }, "All statuses"),
      statuses.map((s) => /* @__PURE__ */ React3.createElement("option", { key: s }, s))
    ),
    insight && /* @__PURE__ */ React3.createElement(
      "select",
      {
        "aria-label": "Filter by freshness",
        value: search.data.show,
        onChange: (e) => search.setData("show", e.target.value)
      },
      /* @__PURE__ */ React3.createElement("option", { value: "" }, "In use"),
      /* @__PURE__ */ React3.createElement("option", { value: "due" }, "Due for a check"),
      /* @__PURE__ */ React3.createElement("option", { value: "history" }, "History"),
      /* @__PURE__ */ React3.createElement("option", { value: "all" }, "Everything")
    ),
    !insight && /* @__PURE__ */ React3.createElement(
      "select",
      {
        "aria-label": "Filter by insight",
        value: search.data.insight_id,
        onChange: (e) => search.setData("insight_id", e.target.value)
      },
      /* @__PURE__ */ React3.createElement("option", { value: "" }, "All insights"),
      insightOptions.map((i) => /* @__PURE__ */ React3.createElement("option", { key: i.id, value: i.id }, i.title))
    ),
    /* @__PURE__ */ React3.createElement(Button, { variant: "outline" }, "Search"),
    filtered && /* @__PURE__ */ React3.createElement(Link, { href: url(page), className: "me-link" }, "Reset")
  ), !records.total ? /* @__PURE__ */ React3.createElement("div", { className: "me-library-empty" }, /* @__PURE__ */ React3.createElement("h2", null, filtered ? "No matching records" : insight ? "What changed for your customers?" : "What question should your next piece answer?"), /* @__PURE__ */ React3.createElement("p", null, filtered ? "Try a different topic or status." : insight ? "Add a finding and its sources, or ask an agent to run gather_insights." : "Start with an insight, add a brief here or ask an agent to run content_ideation."), !filtered && /* @__PURE__ */ React3.createElement(
    Link,
    {
      className: "me-link",
      href: url(insight ? "business" : "insights")
    },
    insight ? "Review business profile" : "Browse insights",
    " ",
    "\u2192"
  )) : /* @__PURE__ */ React3.createElement("small", null, records.total, " ", name, records.total === 1 ? "" : "s"), records.data.map((row) => {
    const source = insightOptions.find(
      (i) => i.id === row.insight_id
    );
    return /* @__PURE__ */ React3.createElement("article", { key: row.id, className: "me-library-item" }, /* @__PURE__ */ React3.createElement("div", { className: "me-actions" }, row.status && /* @__PURE__ */ React3.createElement("span", { className: "me-tag" }, row.status), ["Due for a check", "Replaced"].includes(
      row.freshness
    ) && /* @__PURE__ */ React3.createElement("span", { className: "me-tag me-tag-warn" }, row.freshness), /* @__PURE__ */ React3.createElement("small", null, [
      "#" + row.id,
      row.topic,
      row.segment,
      insight && row.confidence && row.confidence + " confidence",
      row.channel,
      row.format,
      row.observed_on && "Observed " + row.observed_on,
      row.target_date && "Target " + row.target_date
    ].filter(Boolean).join(" \xB7 "))), /* @__PURE__ */ React3.createElement("h2", null, row.title), /* @__PURE__ */ React3.createElement("p", null, row.finding || row.angle), row.relevance && /* @__PURE__ */ React3.createElement("p", null, /* @__PURE__ */ React3.createElement("b", null, "Why it matters "), row.relevance), row.lifespan && /* @__PURE__ */ React3.createElement("p", null, /* @__PURE__ */ React3.createElement("b", null, "Holds "), validityText(row), row.freshness === "Current" && row.review_at && " \xB7 check again " + day(row.review_at), row.freshness === "Due for a check" && " \xB7 check was due " + day(row.review_at)), row.successor && /* @__PURE__ */ React3.createElement(
      Link,
      {
        href: url(
          "insights?edit=" + row.successor.id
        ),
        className: "me-link"
      },
      "Replaced by #",
      row.successor.id,
      " \xB7",
      " ",
      row.successor.title
    ), source && /* @__PURE__ */ React3.createElement(
      Link,
      {
        href: url("insights?edit=" + source.id),
        className: "me-link"
      },
      "Insight #",
      source.id,
      " \xB7 ",
      source.title
    ), source && source.freshness !== "Current" && /* @__PURE__ */ React3.createElement("p", { className: "me-error" }, {
      "Due for a check": "This insight is due for a check. Verify it before you publish.",
      Replaced: "This insight was replaced by newer data. Review the idea.",
      Archived: "This insight is archived. Review the idea."
    }[source.freshness]), row.links?.length > 0 && /* @__PURE__ */ React3.createElement("details", null, /* @__PURE__ */ React3.createElement("summary", null, row.links.length, " linked", " ", row.links.length === 1 ? "reference" : "references"), /* @__PURE__ */ React3.createElement(SavedLinks, { links: row.links })), /* @__PURE__ */ React3.createElement("div", { className: "me-actions" }, row.freshness === "Due for a check" && /* @__PURE__ */ React3.createElement(React3.Fragment, null, /* @__PURE__ */ React3.createElement(
      Button,
      {
        onClick: () => router.post(
          url(
            "insights/" + row.id + "/confirm"
          ),
          {},
          { preserveScroll: true }
        )
      },
      "Still true"
    ), /* @__PURE__ */ React3.createElement(
      Button,
      {
        variant: "outline",
        onClick: () => start({
          supersedes_id: row.id,
          title: row.title,
          topic: row.topic,
          segment: row.segment,
          lifespan: row.lifespan,
          holds_while: row.holds_while,
          status: statuses[0]
        })
      },
      "Replace with newer data"
    )), /* @__PURE__ */ React3.createElement(
      Button,
      {
        variant: "outline",
        onClick: () => start(row)
      },
      "View & edit"
    ), insight && /* @__PURE__ */ React3.createElement(React3.Fragment, null, /* @__PURE__ */ React3.createElement(
      Link,
      {
        className: "me-link",
        href: url(
          "content-ideas?insight_id=" + row.id + "&create=1"
        )
      },
      "Create idea \u2192"
    ), /* @__PURE__ */ React3.createElement(
      Link,
      {
        className: "me-link",
        href: url(
          "content-ideas?insight_id=" + row.id
        )
      },
      "Related ideas"
    ))));
  }), /* @__PURE__ */ React3.createElement(Pager2, { records })));
}

// resources/js/performance.jsx
var {
  React: React4,
  inertia: { router: router2, useForm: useForm2, usePage: usePage3 },
  adminUrl: adminUrl3,
  ui: { Button: Button2 }
} = admin;
var { useState } = React4;
var to = (path) => adminUrl3("marketing/" + path);
var NAMES = { google: "Google", meta: "Meta" };
var number = (value) => Number(value ?? 0).toLocaleString();
var day2 = (date) => (/* @__PURE__ */ new Date(date + "T00:00")).toLocaleDateString(void 0, {
  day: "numeric",
  month: "short",
  year: "numeric"
});
var span = (period) => day2(period.from) + " \u2013 " + day2(period.to);
var FIGURES = {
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
  events: "Times recorded",
  views: "Views",
  interactions: "Interactions",
  profile_views: "Profile visits",
  average_daily_reach: "Reach per day",
  followers: "Followers"
};
var NAMED = {
  meta_ads: {
    clicks: "Link clicks",
    conversions: "Results",
    cost_per_conversion: "Cost per result"
  },
  instagram: { clicks: "Website clicks" },
  facebook: { profile_views: "Page visits" }
};
var HINTS = {
  google_ads: "Conversions still come in for clicks of the last weeks.",
  meta_ads: "A result is what the campaign aims for, such as a chat, a lead or a click. Results still come in for the last weeks.",
  instagram: "Includes paid views of boosted posts.",
  facebook: "Includes paid views of boosted posts and ads."
};
var show = (key, value, currency) => {
  if (value === null || value === void 0) return "\u2013";
  if (key.startsWith("cost") && currency)
    return Number(value).toLocaleString(void 0, {
      style: "currency",
      currency,
      currencyDisplay: "narrowSymbol",
      maximumFractionDigits: value < 100 ? 2 : 0,
      minimumFractionDigits: 0
    });
  return number(value) + (key.endsWith("_percent") ? "%" : "");
};
var LOWER_IS_BETTER = [
  "average_position",
  "cost_per_click",
  "cost_per_conversion"
];
function Change({ name, now, before }) {
  if (!before || now === null || now === void 0) return null;
  const percent = Math.round((now - before) * 100 / before);
  const good = LOWER_IS_BETTER.includes(name) ? percent < 0 : percent > 0;
  return /* @__PURE__ */ React4.createElement(
    "small",
    {
      className: percent === 0 || name === "cost" ? "" : good ? "me-change-up" : "me-change-down"
    },
    percent > 0 ? "+" : "",
    percent,
    "%"
  );
}
var PATH = { width: 600, height: 150 };
function Chart({ chart, name, label, currency }) {
  const [at, setAt] = useState(null);
  const { now, before, interval } = chart;
  if (now.length < 2) return null;
  const values = (points) => points.map((point2) => point2[name] ?? null);
  const top = Math.max(...values(now), ...values(before), 0) || 1;
  const x = (i) => i * PATH.width / (now.length - 1);
  const y = (value) => PATH.height - value * (PATH.height - 8) / top;
  const line = (points) => values(points.slice(0, now.length)).map(
    (value, i, all) => value === null ? "" : (i && all[i - 1] !== null ? "L" : "M") + x(i).toFixed(1) + " " + y(value).toFixed(1)
  ).join("");
  const point = at === null ? null : now[Math.min(at, now.length - 1)];
  const old = at === null ? null : before[at];
  const when = (step) => (interval === "week" ? "Week of " : "") + day2(step.start);
  const read = (e) => {
    const box = e.currentTarget.getBoundingClientRect();
    const i = Math.round(
      (e.clientX - box.left) / box.width * (now.length - 1)
    );
    setAt(Math.min(now.length - 1, Math.max(0, i)));
  };
  return /* @__PURE__ */ React4.createElement("figure", { className: "me-chart" }, /* @__PURE__ */ React4.createElement("figcaption", null, point ? /* @__PURE__ */ React4.createElement(React4.Fragment, null, /* @__PURE__ */ React4.createElement("b", null, show(name, point[name], currency)), " ", when(point), old && " \xB7 before: " + show(name, old[name], currency) + " (" + day2(old.start) + ")") : /* @__PURE__ */ React4.createElement(React4.Fragment, null, label, " per ", interval, ", highest", " ", show(name, top === 1 ? null : top, currency), before.length > 0 && " \xB7 dashed: compared period")), /* @__PURE__ */ React4.createElement(
    "svg",
    {
      viewBox: `0 0 ${PATH.width} ${PATH.height}`,
      preserveAspectRatio: "none",
      role: "img",
      "aria-label": `${label} per ${interval}, from ${show(name, now[0][name], currency)} on ${day2(now[0].start)} to ${show(name, now.at(-1)[name], currency)} on ${day2(now.at(-1).start)}`,
      onPointerMove: read,
      onPointerDown: read,
      onPointerLeave: () => setAt(null)
    },
    /* @__PURE__ */ React4.createElement(
      "path",
      {
        className: "me-chart-base",
        d: `M0 ${PATH.height}H${PATH.width}`
      }
    ),
    before.length > 1 && /* @__PURE__ */ React4.createElement("path", { className: "me-chart-before", d: line(before) }),
    /* @__PURE__ */ React4.createElement("path", { className: "me-chart-now", d: line(now) }),
    point && /* @__PURE__ */ React4.createElement(
      "path",
      {
        className: "me-chart-at",
        d: `M${x(Math.min(at, now.length - 1))} 0V${PATH.height}`
      }
    )
  ), /* @__PURE__ */ React4.createElement("div", { className: "me-chart-ends", "aria-hidden": "true" }, /* @__PURE__ */ React4.createElement("small", null, day2(now[0].start)), /* @__PURE__ */ React4.createElement("small", null, day2(now.at(-1).start))));
}
function Lists({ lists, service, currency }) {
  const [tab, setTab] = useState(0);
  const [all, setAll] = useState(false);
  const [find, setFind] = useState("");
  const list = lists[Math.min(tab, lists.length - 1)];
  const key = list.metric;
  const found = list.rows.filter(
    (row) => row.label.toLowerCase().includes(find.trim().toLowerCase())
  );
  const rows = all || find ? found : found.slice(0, 8);
  return /* @__PURE__ */ React4.createElement(React4.Fragment, null, /* @__PURE__ */ React4.createElement("div", { className: "me-actions me-source-tabs" }, lists.map(({ title }, i) => /* @__PURE__ */ React4.createElement(
    "button",
    {
      key: title,
      type: "button",
      className: "me-chip",
      "aria-pressed": list === lists[i],
      onClick: () => {
        setTab(i);
        setAll(false);
        setFind("");
      }
    },
    title
  ))), (all || find) && list.rows.length > 8 && /* @__PURE__ */ React4.createElement(
    "input",
    {
      className: "me-find",
      type: "search",
      "aria-label": "Find in " + list.title,
      placeholder: "Find in this list",
      value: find,
      onChange: (e) => setFind(e.target.value)
    }
  ), rows.length ? /* @__PURE__ */ React4.createElement("ol", { className: "me-ranking" }, rows.map((row) => /* @__PURE__ */ React4.createElement("li", { key: row.label }, /* @__PURE__ */ React4.createElement("span", { title: row.label }, row.label || "(not set)", key === "cost" && /* @__PURE__ */ React4.createElement("small", null, number(row.current.clicks), " clicks \xB7", " ", number(row.current.conversions), " ", service === "meta_ads" ? "results" : "conversions", row.current.cost_per_conversion !== null && " \xB7 " + show(
    "cost",
    row.current.cost_per_conversion,
    currency
  ) + " each"), key === "clicks" && /* @__PURE__ */ React4.createElement("small", null, number(row.current.impressions), " ", "impressions \xB7 position", " ", show(
    "position",
    row.current.average_position
  )), key === "sessions" && /* @__PURE__ */ React4.createElement("small", null, show(
    "engaged_percent",
    row.current.engaged_percent
  ), " ", "engaged \xB7", " ", number(row.current.key_events), " key events"), key === "events" && list.title === "Event" && row.current.key_events > 0 && /* @__PURE__ */ React4.createElement("small", null, "Key event")), /* @__PURE__ */ React4.createElement("b", null, show(key, row.current[key], currency)), /* @__PURE__ */ React4.createElement(
    Change,
    {
      name: key,
      now: row.current[key],
      before: row.previous?.[key]
    }
  )))) : /* @__PURE__ */ React4.createElement("p", null, find ? "Nothing found." : "Nothing recorded in this period."), !find && list.rows.length > 8 && /* @__PURE__ */ React4.createElement(
    "button",
    {
      type: "button",
      className: "me-more",
      "aria-expanded": all,
      onClick: () => setAll(!all)
    },
    all ? "Show less" : `Show ${list.rows.length === 50 ? "the first 50" : "all " + list.rows.length}`
  ));
}
function Posts({ posts }) {
  const [all, setAll] = useState(false);
  if (!posts.length) return /* @__PURE__ */ React4.createElement("p", null, "No posts in this period.");
  return /* @__PURE__ */ React4.createElement(React4.Fragment, null, /* @__PURE__ */ React4.createElement("ol", { className: "me-ranking me-posts" }, (all ? posts : posts.slice(0, 8)).map((post) => /* @__PURE__ */ React4.createElement("li", { key: post.id }, /* @__PURE__ */ React4.createElement("span", null, /^https:/.test(post.url ?? "") ? /* @__PURE__ */ React4.createElement(
    "a",
    {
      href: post.url,
      target: "_blank",
      rel: "noreferrer"
    },
    post.text || "Post without text"
  ) : post.text || "Post without text", /* @__PURE__ */ React4.createElement("small", null, day2(post.published_at.slice(0, 10)), " \xB7", " ", (post.type ?? "post").replace(/_/g, " "), post.interactions !== null && " \xB7 " + number(post.interactions) + " interactions")), /* @__PURE__ */ React4.createElement("b", null, show("views", post.views)), /* @__PURE__ */ React4.createElement("small", null, "views")))), posts.length > 8 && /* @__PURE__ */ React4.createElement(
    "button",
    {
      type: "button",
      className: "me-more",
      "aria-expanded": all,
      onClick: () => setAll(!all)
    },
    all ? "Show less" : "Show " + posts.length
  ));
}
function Events({ events, onChoose }) {
  const { names, chosen, trend, lists } = events;
  return /* @__PURE__ */ React4.createElement("div", { className: "me-event" }, /* @__PURE__ */ React4.createElement("h3", null, "Follow one event"), /* @__PURE__ */ React4.createElement("p", null, "Choose what counts for you, such as a click on the chat button or a sent form."), /* @__PURE__ */ React4.createElement(
    "select",
    {
      "aria-label": "Event",
      value: chosen.label,
      onChange: (e) => onChoose(e.target.value)
    },
    names.map(({ name, count, key }) => /* @__PURE__ */ React4.createElement("option", { key: name, value: name }, name, " (", number(count), ")", key ? " \xB7 key event" : ""))
  ), /* @__PURE__ */ React4.createElement("p", { className: "me-event-count" }, /* @__PURE__ */ React4.createElement("b", null, number(chosen.current.events)), " times", " ", /* @__PURE__ */ React4.createElement(
    Change,
    {
      name: "events",
      now: chosen.current.events,
      before: chosen.previous?.events
    }
  )), /* @__PURE__ */ React4.createElement(
    Chart,
    {
      key: chosen.label,
      chart: trend,
      name: "events",
      label: chosen.label
    }
  ), lists.length > 0 ? /* @__PURE__ */ React4.createElement(Lists, { key: "l" + chosen.label, lists }) : /* @__PURE__ */ React4.createElement("small", null, "Recorded on every visit. See the lists above for where visits come from."));
}
function Source({ source, title, onEvent }) {
  const { totals, lists = [], posts, period, asked } = source;
  const [picked, pick] = useState(null);
  const names = totals ? Object.keys(totals.current) : [];
  const name = names.includes(picked) ? picked : lists[0]?.metric ?? names[0];
  const call = (key) => NAMED[source.service]?.[key] ?? FIGURES[key];
  const cut = period && (period.from !== asked.from || period.to !== asked.to);
  return /* @__PURE__ */ React4.createElement("section", { className: "me-source" }, /* @__PURE__ */ React4.createElement("div", { className: "me-heading" }, /* @__PURE__ */ React4.createElement("div", null, /* @__PURE__ */ React4.createElement("h2", null, title), /* @__PURE__ */ React4.createElement("small", null, source.name)), source.data_to && /* @__PURE__ */ React4.createElement("small", null, "Data until ", day2(source.data_to))), source.error && /* @__PURE__ */ React4.createElement("div", { role: "alert" }, source.error), !source.data_to && !source.error && /* @__PURE__ */ React4.createElement("p", null, "The first figures are on their way. Reload in a minute."), source.data_to && !totals && /* @__PURE__ */ React4.createElement("p", null, "No figures in this period. They run from", " ", day2(source.data_from), " to ", day2(source.data_to), "."), totals && /* @__PURE__ */ React4.createElement(React4.Fragment, null, /* @__PURE__ */ React4.createElement("div", { className: "me-figures" }, names.map((key) => /* @__PURE__ */ React4.createElement(
    "button",
    {
      key,
      type: "button",
      "aria-pressed": key === name,
      title: "Show " + call(key) + " in the chart",
      onClick: () => pick(key)
    },
    /* @__PURE__ */ React4.createElement("span", null, call(key)),
    /* @__PURE__ */ React4.createElement("b", null, show(
      key,
      totals.current[key],
      source.currency
    )),
    /* @__PURE__ */ React4.createElement(
      Change,
      {
        name: key,
        now: totals.current[key],
        before: totals.previous?.[key]
      }
    )
  ))), /* @__PURE__ */ React4.createElement("small", null, span(period), source.before && ", compared with " + span(source.before), cut && ". The rest of the chosen period has no figures yet", source.no_comparison && ". No comparison: figures start on " + day2(source.data_from), "."), HINTS[source.service] && /* @__PURE__ */ React4.createElement("small", { className: "me-hint" }, HINTS[source.service]), /* @__PURE__ */ React4.createElement(
    Chart,
    {
      chart: source.trend,
      name,
      label: call(name),
      currency: source.currency
    }
  )), posts && source.data_to && /* @__PURE__ */ React4.createElement(React4.Fragment, null, /* @__PURE__ */ React4.createElement("h3", null, "Posts"), /* @__PURE__ */ React4.createElement(Posts, { posts })), totals && lists.length > 0 && /* @__PURE__ */ React4.createElement(
    Lists,
    {
      lists,
      service: source.service,
      currency: source.currency
    }
  ), source.events && /* @__PURE__ */ React4.createElement(Events, { events: source.events, onChoose: onEvent }));
}
var RANGES = {
  7: "Last 7 days",
  28: "Last 28 days",
  90: "Last 90 days",
  365: "Last 12 months",
  month: "This month",
  last_month: "Last month",
  custom: "Choose dates"
};
function Filter({ filter, busy, onChange }) {
  const [dates, setDates] = useState(null);
  const custom = dates ?? (filter.range === "custom" ? filter : null);
  return /* @__PURE__ */ React4.createElement(
    "form",
    {
      className: "me-range",
      "aria-busy": busy,
      onSubmit: (e) => {
        e.preventDefault();
        onChange({ range: "custom", from: dates.from, to: dates.to });
        setDates(null);
      }
    },
    /* @__PURE__ */ React4.createElement("label", null, "Period", /* @__PURE__ */ React4.createElement(
      "select",
      {
        value: custom ? "custom" : filter.range,
        onChange: (e) => {
          if (e.target.value === "custom")
            return setDates({
              from: filter.from ?? "",
              to: filter.to ?? ""
            });
          setDates(null);
          onChange({
            range: e.target.value,
            from: null,
            to: null
          });
        }
      },
      [
        "7",
        "28",
        "90",
        "365",
        "month",
        "last_month",
        "custom"
      ].map((key) => /* @__PURE__ */ React4.createElement("option", { key, value: key }, RANGES[key]))
    )),
    custom && /* @__PURE__ */ React4.createElement(React4.Fragment, null, [
      ["from", "From"],
      ["to", "Until"]
    ].map(([key, label]) => /* @__PURE__ */ React4.createElement("label", { key }, label, /* @__PURE__ */ React4.createElement(
      "input",
      {
        type: "date",
        name: key,
        required: true,
        min: key === "to" ? custom.from || void 0 : void 0,
        value: custom[key] ?? "",
        onChange: (e) => setDates({
          from: custom.from,
          to: custom.to,
          [key]: e.target.value
        })
      }
    ))), dates && /* @__PURE__ */ React4.createElement(Button2, { type: "submit", disabled: busy }, "Show")),
    /* @__PURE__ */ React4.createElement("label", null, "Compare with", /* @__PURE__ */ React4.createElement(
      "select",
      {
        value: filter.compare,
        onChange: (e) => onChange({ compare: e.target.value })
      },
      /* @__PURE__ */ React4.createElement("option", { value: "previous" }, "Period before"),
      /* @__PURE__ */ React4.createElement("option", { value: "last_year" }, "Last year"),
      /* @__PURE__ */ React4.createElement("option", { value: "none" }, "Nothing")
    )),
    /* @__PURE__ */ React4.createElement("label", null, "Lists show", /* @__PURE__ */ React4.createElement(
      "select",
      {
        value: filter.order,
        disabled: filter.compare === "none",
        onChange: (e) => onChange({ order: e.target.value })
      },
      /* @__PURE__ */ React4.createElement("option", { value: "top" }, "Highest first"),
      /* @__PURE__ */ React4.createElement("option", { value: "rising" }, "Biggest rise first"),
      /* @__PURE__ */ React4.createElement("option", { value: "falling" }, "Biggest drop first")
    ))
  );
}
function Choose({ provider, options, sources, services, cancel }) {
  const current = (service) => sources.find((s) => s.service === service)?.external_id;
  const only = (service) => options[service].length === 1 ? options[service][0].id : "";
  const form = useForm2(
    Object.fromEntries(
      Object.keys(services).map((service) => [
        service,
        current(service) ?? only(service)
      ])
    )
  );
  return /* @__PURE__ */ React4.createElement("section", null, /* @__PURE__ */ React4.createElement("h2", null, "Choose what to follow from ", NAMES[provider]), /* @__PURE__ */ React4.createElement("p", null, "One of each. The last 14 months are read once, then every morning."), options.errors.map((error) => /* @__PURE__ */ React4.createElement("div", { role: "alert", key: error }, error)), /* @__PURE__ */ React4.createElement(
    "form",
    {
      onSubmit: (e) => {
        e.preventDefault();
        form.post(to("performance/" + provider + "/choose"));
      }
    },
    /* @__PURE__ */ React4.createElement("div", { className: "me-grid" }, Object.entries(services).map(([service, label]) => /* @__PURE__ */ React4.createElement("label", { key: service }, label, /* @__PURE__ */ React4.createElement(
      "select",
      {
        name: service,
        value: form.data[service],
        onChange: (e) => form.setData(service, e.target.value)
      },
      /* @__PURE__ */ React4.createElement("option", { value: "" }, options[service].length ? "Do not follow" : "Nothing found for this account"),
      options[service].map((o) => /* @__PURE__ */ React4.createElement("option", { key: o.id, value: o.id }, o.name))
    ), form.errors[service] && /* @__PURE__ */ React4.createElement("small", { className: "me-error" }, form.errors[service])))),
    /* @__PURE__ */ React4.createElement("div", { className: "me-actions" }, /* @__PURE__ */ React4.createElement(Button2, { type: "submit", disabled: form.processing }, form.processing ? "Saving\u2026" : "Save and sync"), cancel && /* @__PURE__ */ React4.createElement(
      Button2,
      {
        type: "button",
        variant: "outline",
        onClick: cancel
      },
      "Cancel"
    ))
  ));
}
function Connect({ oauthReady, serviceAccountReady, redirectUri, again }) {
  const [busy, setBusy] = useState(false);
  const post = (path) => router2.post(
    to("google/" + path),
    {},
    { onStart: () => setBusy(true), onFinish: () => setBusy(false) }
  );
  return /* @__PURE__ */ React4.createElement(React4.Fragment, null, /* @__PURE__ */ React4.createElement("div", { className: "me-actions" }, oauthReady && /* @__PURE__ */ React4.createElement(Button2, { disabled: busy, onClick: () => post("connect") }, again ? "Connect again" : "Connect Google"), serviceAccountReady && !again && /* @__PURE__ */ React4.createElement(
    Button2,
    {
      variant: oauthReady ? "outline" : "default",
      disabled: busy,
      onClick: () => post("service-account")
    },
    "Use this server's service account"
  )), !oauthReady && !again && /* @__PURE__ */ React4.createElement("div", { className: "me-setup" }, /* @__PURE__ */ React4.createElement("b", null, "To sign in with a Google account"), /* @__PURE__ */ React4.createElement("p", null, "Create an OAuth client of type Web application in Google Cloud with this redirect address, then put its client ID and secret on the server."), /* @__PURE__ */ React4.createElement("pre", null, redirectUri)));
}
function ConnectMeta({ again }) {
  const form = useForm2({ token: "" });
  return /* @__PURE__ */ React4.createElement(
    "form",
    {
      className: "me-token",
      onSubmit: (e) => {
        e.preventDefault();
        form.post(to("meta/connect"), {
          onSuccess: () => form.reset()
        });
      }
    },
    /* @__PURE__ */ React4.createElement("label", null, again ? "New access token" : "Access token", /* @__PURE__ */ React4.createElement(
      "input",
      {
        type: "password",
        name: "token",
        autoComplete: "off",
        required: true,
        value: form.data.token,
        onChange: (e) => form.setData("token", e.target.value)
      }
    ), form.errors.token && /* @__PURE__ */ React4.createElement("small", { className: "me-error" }, form.errors.token)),
    /* @__PURE__ */ React4.createElement(Button2, { type: "submit", disabled: form.processing }, form.processing ? "Checking\u2026" : "Connect Meta"),
    /* @__PURE__ */ React4.createElement("details", { open: !again }, /* @__PURE__ */ React4.createElement("summary", null, "How to get a token"), /* @__PURE__ */ React4.createElement("ol", null, /* @__PURE__ */ React4.createElement("li", null, "Make sure the Instagram account is a Business or Creator account and linked to your Facebook Page."), /* @__PURE__ */ React4.createElement("li", null, "On", " ", /* @__PURE__ */ React4.createElement(
      "a",
      {
        href: "https://developers.facebook.com/apps",
        target: "_blank",
        rel: "noreferrer"
      },
      "Meta for Developers"
    ), ", create an app in your business portfolio with these use cases: Measure ad performance data with Marketing API, Manage everything on your Page, Manage messaging & content on Instagram."), /* @__PURE__ */ React4.createElement("li", null, "In", " ", /* @__PURE__ */ React4.createElement(
      "a",
      {
        href: "https://business.facebook.com/settings",
        target: "_blank",
        rel: "noreferrer"
      },
      "Business settings"
    ), " ", "\u2192 System users, add a system user with the Employee role. Assign the app, the ad account and the Page to it, with access to view performance."), /* @__PURE__ */ React4.createElement("li", null, "Generate a token for that app and tick these permissions:", /* @__PURE__ */ React4.createElement("pre", null, "ads_read\npages_show_list\npages_read_engagement\nread_insights\ninstagram_basic\ninstagram_manage_insights"))), /* @__PURE__ */ React4.createElement("p", null, "The token is stored encrypted and not shown again. This app only reads."))
  );
}
function Connection({ provider, connection, choosing, onChoose, children }) {
  const soon = connection.expires_on && new Date(connection.expires_on) - Date.now() < 14 * 864e5;
  return /* @__PURE__ */ React4.createElement("section", null, /* @__PURE__ */ React4.createElement("h2", null, NAMES[provider], " connection"), /* @__PURE__ */ React4.createElement("p", null, {
    service_account: "Service account: ",
    oauth: "Google account: ",
    token: "System user: "
  }[connection.type] ?? "", connection.email, connection.expires_on && ". The token works until " + day2(connection.expires_on.slice(0, 10)) + "."), connection.missing && /* @__PURE__ */ React4.createElement("p", { className: "me-error" }, "Permissions the token lacks: ", connection.missing, ". Without them some figures stay empty."), soon && !connection.error && /* @__PURE__ */ React4.createElement("div", { role: "alert" }, "This token expires soon. Paste a new one to keep the daily sync going."), (soon || connection.missing) && !connection.error && children, /* @__PURE__ */ React4.createElement("div", { className: "me-actions" }, !choosing && /* @__PURE__ */ React4.createElement(Button2, { variant: "outline", onClick: onChoose }, "Change what is followed"), /* @__PURE__ */ React4.createElement(Disconnect, { provider })));
}
function Disconnect({ provider }) {
  const [asking, ask] = useState(false);
  const form = useForm2({ erase: false });
  if (!asking)
    return /* @__PURE__ */ React4.createElement(Button2, { variant: "outline", onClick: () => ask(true) }, "Disconnect");
  return /* @__PURE__ */ React4.createElement(
    "form",
    {
      className: "me-answer",
      onSubmit: (e) => {
        e.preventDefault();
        form.post(to("performance/" + provider + "/disconnect"));
      }
    },
    /* @__PURE__ */ React4.createElement("h2", null, "Disconnect ", NAMES[provider], "?"),
    /* @__PURE__ */ React4.createElement("p", null, "The daily sync stops and agents no longer see these figures."),
    /* @__PURE__ */ React4.createElement("label", { className: "me-check" }, /* @__PURE__ */ React4.createElement(
      "input",
      {
        type: "checkbox",
        checked: form.data.erase,
        onChange: (e) => form.setData("erase", e.target.checked)
      }
    ), "Also delete the figures stored here"),
    /* @__PURE__ */ React4.createElement("div", { className: "me-choices" }, /* @__PURE__ */ React4.createElement(
      Button2,
      {
        type: "submit",
        variant: "destructive",
        disabled: form.processing
      },
      "Disconnect"
    ), /* @__PURE__ */ React4.createElement(
      Button2,
      {
        type: "button",
        variant: "outline",
        onClick: () => ask(false)
      },
      "Cancel"
    ))
  );
}
var INTRO = {
  google: [
    "Connect Search Console, Analytics and Google Ads",
    "See which searches, sources and ads bring visitors. This app only reads. Google asks for more on Google Ads because it has no read-only permission for it."
  ],
  meta: [
    "Connect Meta Ads, Instagram and Facebook",
    "See what ads cost and bring, and how posts perform. This app only reads."
  ]
};
function Performance(props) {
  const {
    connections,
    sources,
    services,
    providers,
    canConnect,
    options = {},
    filter,
    Header: Header2
  } = props;
  const { errors = {} } = usePage3().props;
  const [busy, setBusy] = useState(false);
  const [loading, setLoading] = useState(false);
  const open = (query) => router2.get(to("performance" + query));
  const view = (change) => {
    const next = { ...filter, ...change };
    const query = Object.fromEntries(
      Object.entries(next).filter(
        ([key, value]) => value && (!["from", "to"].includes(key) || next.range === "custom") && value !== { range: "28", compare: "previous", order: "top" }[key]
      )
    );
    router2.get(to("performance"), query, {
      preserveState: true,
      preserveScroll: true,
      onStart: () => setLoading(true),
      onFinish: () => setLoading(false)
    });
  };
  const connect = (provider, again) => provider === "meta" ? /* @__PURE__ */ React4.createElement(ConnectMeta, { again }) : /* @__PURE__ */ React4.createElement(Connect, { ...props, again });
  const of = (provider) => sources.filter((s) => providers[provider].includes(s.service));
  return /* @__PURE__ */ React4.createElement(React4.Fragment, null, /* @__PURE__ */ React4.createElement(
    Header2,
    {
      title: "Performance",
      detail: "Search, website, ads and social media, read every morning. Agents use the same figures."
    },
    canConnect && sources.length > 0 && /* @__PURE__ */ React4.createElement(
      Button2,
      {
        variant: "outline",
        disabled: busy,
        onClick: () => router2.post(
          to("performance/sync"),
          {},
          {
            preserveScroll: true,
            onStart: () => setBusy(true),
            onFinish: () => setBusy(false)
          }
        )
      },
      busy ? "Starting\u2026" : "Sync now"
    )
  ), Object.keys(providers).map((provider) => /* @__PURE__ */ React4.createElement(React4.Fragment, { key: provider }, errors[provider] && /* @__PURE__ */ React4.createElement("div", { role: "alert" }, errors[provider]), connections[provider]?.error && /* @__PURE__ */ React4.createElement("div", { role: "alert" }, connections[provider].error, canConnect && connect(provider, true)), options[provider] && /* @__PURE__ */ React4.createElement(
    Choose,
    {
      provider,
      options: options[provider],
      sources,
      services: Object.fromEntries(
        providers[provider].map((key) => [
          key,
          services[key]
        ])
      ),
      cancel: of(provider).length ? () => open("") : null
    }
  ))), sources.some((source) => source.data_to) && /* @__PURE__ */ React4.createElement(
    Filter,
    {
      key: [filter.range, filter.from, filter.to].join(),
      filter,
      busy: loading,
      onChange: view
    }
  ), sources.map((source) => /* @__PURE__ */ React4.createElement(
    Source,
    {
      onEvent: (event) => view({ event }),
      key: source.id,
      source,
      title: services[source.service]
    }
  )), Object.keys(providers).map(
    (provider) => !connections[provider] ? /* @__PURE__ */ React4.createElement("section", { key: provider }, /* @__PURE__ */ React4.createElement("h2", null, INTRO[provider][0]), /* @__PURE__ */ React4.createElement("p", null, INTRO[provider][1]), canConnect ? connect(provider, false) : /* @__PURE__ */ React4.createElement("p", null, "Ask an administrator to connect", " ", NAMES[provider], ".")) : canConnect && /* @__PURE__ */ React4.createElement(
      Connection,
      {
        key: provider,
        provider,
        connection: connections[provider],
        choosing: !!options[provider],
        onChoose: () => open("?choose=" + provider)
      },
      provider === "meta" && /* @__PURE__ */ React4.createElement(ConnectMeta, { again: true })
    )
  ));
}

// resources/js/reviews.jsx
var {
  React: React5,
  adminUrl: adminUrl4,
  inertia: { Link: Link2, useForm: useForm3 },
  ui: { Button: Button3 }
} = admin;
var reviewUrl = (suffix = "") => adminUrl4("marketing/reviews" + suffix);
var labels = {
  business: "Business profile",
  prospects: "Prospect",
  competitors: "Competitor",
  campaigns: "Campaign",
  insights: "Insight",
  content_ideas: "Content idea"
};
var humanize = (key) => key.replaceAll("_", " ").replace(/^./, (c) => c.toUpperCase());
var REASONS = {
  prospects: [
    "Wrong industry",
    "Too small for us",
    "Too big for us",
    "Wrong location",
    "Weak evidence",
    "Already in contact"
  ],
  competitors: [
    "Not a real competitor",
    "Different market",
    "Weak evidence",
    "Already known"
  ],
  content_ideas: [
    "Not our style",
    "Too generic",
    "Topic not relevant",
    "Too salesy",
    "Already covered"
  ],
  campaigns: [
    "Not our style",
    "Wrong audience",
    "Weak offer",
    "Not a priority now"
  ],
  other: [
    "Not relevant",
    "Weak evidence",
    "Already known",
    "Not a priority now"
  ]
};
function Decision({ form, item }) {
  const [mode, setMode] = React5.useState(null);
  const rejecting = mode === "rejected";
  const note = form.data.feedback;
  const send = (decision) => {
    form.transform(
      (data) => decision === "approved" ? { changes: data.changes, decision } : { feedback: data.feedback, decision }
    );
    form.post(reviewUrl("/" + item.id), { preserveScroll: true });
  };
  const choose = (next) => {
    form.clearErrors();
    form.setData("feedback", "");
    setMode(next);
  };
  const errors = Object.values(form.errors);
  return /* @__PURE__ */ React5.createElement("div", { className: "me-decision" }, errors.length > 0 && /* @__PURE__ */ React5.createElement("div", { role: "alert" }, errors.join(" ")), mode === null ? /* @__PURE__ */ React5.createElement("div", { className: "me-choices" }, /* @__PURE__ */ React5.createElement(
    Button3,
    {
      disabled: form.processing,
      onClick: () => send("approved")
    },
    form.processing ? "Saving\u2026" : item.kind === "campaigns" ? "Approve as draft" : "Approve & save"
  ), /* @__PURE__ */ React5.createElement(
    Button3,
    {
      variant: "outline",
      disabled: form.processing,
      onClick: () => choose("returned")
    },
    "Request changes"
  ), /* @__PURE__ */ React5.createElement(
    Button3,
    {
      variant: "outline",
      className: "me-danger",
      disabled: form.processing,
      onClick: () => choose("rejected")
    },
    "Reject"
  )) : /* @__PURE__ */ React5.createElement(
    "form",
    {
      className: "me-answer",
      onKeyDown: (e) => e.key === "Escape" && choose(null),
      onSubmit: (e) => {
        e.preventDefault();
        send(mode);
      }
    },
    /* @__PURE__ */ React5.createElement("h2", null, rejecting ? "Reject this proposal?" : "Request changes"),
    /* @__PURE__ */ React5.createElement("p", null, rejecting ? "Nothing is saved, and agents can't propose it again unless you move it back to pending. Your reason teaches them what you like." : "The agent reads this and can send a new version."),
    rejecting && /* @__PURE__ */ React5.createElement("div", { className: "me-actions" }, (REASONS[item.kind] ?? REASONS.other).map((reason) => /* @__PURE__ */ React5.createElement(
      "button",
      {
        key: reason,
        type: "button",
        className: "me-chip",
        "aria-pressed": note === reason,
        onClick: () => form.setData(
          "feedback",
          note === reason ? "" : reason
        )
      },
      reason
    ))),
    /* @__PURE__ */ React5.createElement("label", null, rejecting ? "Reason (optional)" : "What should change?", /* @__PURE__ */ React5.createElement(
      "textarea",
      {
        rows: rejecting ? 2 : 3,
        maxLength: 3e3,
        autoFocus: !rejecting,
        required: !rejecting,
        placeholder: rejecting ? "Pick one above, or say it in your own words" : "e.g. Add the source and date for this number",
        value: note,
        onChange: (e) => form.setData("feedback", e.target.value)
      }
    )),
    /* @__PURE__ */ React5.createElement("div", { className: "me-choices" }, /* @__PURE__ */ React5.createElement(
      Button3,
      {
        type: "submit",
        variant: rejecting ? "destructive" : "default",
        disabled: form.processing || !rejecting && !note.trim()
      },
      form.processing ? "Sending\u2026" : rejecting ? "Reject proposal" : "Send to agent"
    ), /* @__PURE__ */ React5.createElement(
      Button3,
      {
        type: "button",
        variant: "outline",
        disabled: form.processing,
        onClick: () => choose(null)
      },
      "Cancel"
    ))
  ));
}
function Reopen({ id }) {
  const form = useForm3({});
  return /* @__PURE__ */ React5.createElement(React5.Fragment, null, form.errors.review && /* @__PURE__ */ React5.createElement("div", { role: "alert" }, form.errors.review), /* @__PURE__ */ React5.createElement(
    Button3,
    {
      variant: "outline",
      disabled: form.processing,
      onClick: () => form.post(reviewUrl("/" + id + "/reopen"), {
        preserveScroll: true
      })
    },
    "Move back to pending"
  ));
}
function Proposal({ item, fields }) {
  const { insightOptions } = admin.inertia.usePage().props;
  const pending = item.status === "pending";
  const form = useForm3({ changes: item.changes, feedback: "" });
  const specs = Object.assign({}, ...Object.values(fields[item.kind]));
  const validity = pending && item.kind === "insights" && (!item.original.lifespan || VALIDITY.some((key) => key in item.changes));
  return /* @__PURE__ */ React5.createElement("details", { className: "me-research me-review" }, /* @__PURE__ */ React5.createElement("summary", null, /* @__PURE__ */ React5.createElement("span", { className: "me-tag" }, labels[item.kind]), " ", item.subject, /* @__PURE__ */ React5.createElement("small", null, "#", item.id, " \xB7 ", Object.keys(item.changes).length, " fields")), /* @__PURE__ */ React5.createElement("section", null, /* @__PURE__ */ React5.createElement("p", null, item.agent, " \xB7 ", new Date(item.created_at).toLocaleString()), /* @__PURE__ */ React5.createElement("div", { className: "me-notice" }, /* @__PURE__ */ React5.createElement("b", null, "Reason and evidence"), /* @__PURE__ */ React5.createElement("pre", null, item.reason)), item.kind === "prospects" && item.original.email && "email" in item.changes && /* @__PURE__ */ React5.createElement("p", null, "Changing the email address clears the previous opt-in."), validity && /* @__PURE__ */ React5.createElement("div", { className: "me-change" }, item.original.lifespan && /* @__PURE__ */ React5.createElement("div", { className: "me-before" }, /* @__PURE__ */ React5.createElement("small", null, "Previous"), /* @__PURE__ */ React5.createElement("pre", null, validityText(item.original))), /* @__PURE__ */ React5.createElement(
    Validity,
    {
      name: "lifespan-" + item.id,
      values: {
        ...item.original,
        ...form.data.changes
      },
      errors: form.errors,
      onChange: (next) => form.setData("changes", {
        ...form.data.changes,
        ...next
      })
    }
  )), Object.entries(item.changes).map(([key, proposed]) => {
    if (validity && VALIDITY.includes(key)) return null;
    if (key === "links" || key === "additional_fields") {
      const saved = (rows) => key === "links" ? /* @__PURE__ */ React5.createElement(SavedLinks, { links: rows }) : /* @__PURE__ */ React5.createElement(SavedFields, { rows });
      const props2 = {
        errors: form.errors,
        onChange: (rows) => form.setData("changes", {
          ...form.data.changes,
          [key]: rows
        })
      };
      return /* @__PURE__ */ React5.createElement("div", { key, className: "me-change" }, item.original[key]?.length > 0 && /* @__PURE__ */ React5.createElement(React5.Fragment, null, /* @__PURE__ */ React5.createElement("small", null, "Previous"), saved(item.original[key])), pending ? key === "links" ? /* @__PURE__ */ React5.createElement(
        ProfileLinks,
        {
          references: [
            "insights",
            "content_ideas"
          ].includes(item.kind),
          links: form.data.changes[key],
          ...props2
        }
      ) : /* @__PURE__ */ React5.createElement(
        AdditionalFields,
        {
          rows: form.data.changes[key],
          ...props2
        }
      ) : /* @__PURE__ */ React5.createElement(React5.Fragment, null, /* @__PURE__ */ React5.createElement("b", null, humanize(key)), /* @__PURE__ */ React5.createElement("small", null, "Proposed"), saved(proposed), item.approved && /* @__PURE__ */ React5.createElement(React5.Fragment, null, /* @__PURE__ */ React5.createElement("small", null, "Approved"), saved(item.approved[key]))));
    }
    const [label, example, type] = specs[key] || [
      humanize(key)
    ];
    const choices = Array.isArray(type) ? type : key === "stage" ? ["New", "Researching", "Qualified"] : item.kind === "campaigns" && key === "channel" ? ["Email", "Ad"] : null;
    const props = {
      value: form.data.changes[key] ?? "",
      onChange: (e) => form.setData("changes", {
        ...form.data.changes,
        [key]: e.target.value
      }),
      "aria-label": label
    };
    return /* @__PURE__ */ React5.createElement("div", { key, className: "me-change" }, /* @__PURE__ */ React5.createElement("b", null, label), item.original[key] != null && /* @__PURE__ */ React5.createElement("div", { className: "me-before" }, /* @__PURE__ */ React5.createElement("small", null, "Previous"), /* @__PURE__ */ React5.createElement("pre", null, item.original[key])), pending ? type === "insight" ? /* @__PURE__ */ React5.createElement(
      InsightSelect,
      {
        options: insightOptions,
        empty: key === "supersedes_id" ? "Nothing, this is a new finding" : void 0,
        ...props
      }
    ) : choices ? /* @__PURE__ */ React5.createElement("select", { ...props }, Array.isArray(type) && /* @__PURE__ */ React5.createElement("option", { value: "" }, "Select\u2026"), choices.map((v) => /* @__PURE__ */ React5.createElement("option", { key: v }, v))) : /* @__PURE__ */ React5.createElement(
      "textarea",
      {
        rows: Math.min(
          12,
          Math.max(
            2,
            Math.ceil(
              String(proposed).length / 45
            )
          )
        ),
        ...props
      }
    ) : /* @__PURE__ */ React5.createElement(React5.Fragment, null, /* @__PURE__ */ React5.createElement("small", null, "Proposed"), /* @__PURE__ */ React5.createElement("pre", null, proposed ?? "Cleared"), item.approved && item.approved[key] !== proposed && /* @__PURE__ */ React5.createElement(React5.Fragment, null, /* @__PURE__ */ React5.createElement("small", null, "Approved edit"), /* @__PURE__ */ React5.createElement("pre", null, item.approved[key] ?? "Cleared"))));
  }), pending ? /* @__PURE__ */ React5.createElement(Decision, { form, item }) : /* @__PURE__ */ React5.createElement(React5.Fragment, null, item.feedback && /* @__PURE__ */ React5.createElement("div", { className: "me-verdict" }, /* @__PURE__ */ React5.createElement("b", null, item.status === "rejected" ? "Why it was rejected" : "Feedback"), /* @__PURE__ */ React5.createElement("pre", null, item.feedback)), item.status === "rejected" && /* @__PURE__ */ React5.createElement(Reopen, { id: item.id }))));
}
function Reviews({
  reviews,
  status,
  pendingReviews,
  strategyFields,
  endpoint
}) {
  return /* @__PURE__ */ React5.createElement(React5.Fragment, null, /* @__PURE__ */ React5.createElement("header", null, /* @__PURE__ */ React5.createElement("div", null, /* @__PURE__ */ React5.createElement("h1", null, "Agent reviews"), /* @__PURE__ */ React5.createElement("p", null, "Check the evidence and edit proposed changes before saving. Campaigns stay in draft."))), /* @__PURE__ */ React5.createElement("div", { className: "me-actions me-tabs" }, ["pending", "approved", "returned", "rejected"].map((s) => /* @__PURE__ */ React5.createElement(
    Link2,
    {
      key: s,
      className: s === status ? "me-action" : "me-outline",
      href: reviewUrl("?status=" + s)
    },
    humanize(s),
    " ",
    s === "pending" && pendingReviews
  ))), !reviews.total && /* @__PURE__ */ React5.createElement("section", null, /* @__PURE__ */ React5.createElement("h2", null, status === "pending" ? "Nothing waiting for review" : "No " + status + " proposals"), /* @__PURE__ */ React5.createElement("p", null, "Agent proposals and your decisions appear here.")), reviews.data.map((item) => /* @__PURE__ */ React5.createElement(
    Proposal,
    {
      key: item.id + item.status,
      item,
      fields: strategyFields
    }
  )), reviews.last_page > 1 && /* @__PURE__ */ React5.createElement("footer", null, reviews.prev_page_url && /* @__PURE__ */ React5.createElement(Link2, { href: reviews.prev_page_url }, "Previous"), "Page ", reviews.current_page, " of ", reviews.last_page, reviews.next_page_url && /* @__PURE__ */ React5.createElement(Link2, { href: reviews.next_page_url }, "Next")), /* @__PURE__ */ React5.createElement("details", { className: "me-research" }, /* @__PURE__ */ React5.createElement("summary", null, "Connect an AI agent"), /* @__PURE__ */ React5.createElement("section", null, /* @__PURE__ */ React5.createElement("p", null, "Use the marketing server with a dedicated agent account. Keep tokens private."), /* @__PURE__ */ React5.createElement("b", null, "HTTP endpoint"), /* @__PURE__ */ React5.createElement("pre", null, endpoint), /* @__PURE__ */ React5.createElement("p", null, "Use a bearer token with AI access and marketing agent permission. A hosted agent needs a reachable HTTPS address."), /* @__PURE__ */ React5.createElement("b", null, "Local command"), /* @__PURE__ */ React5.createElement("pre", null, "php artisan mcp:start marketing"), /* @__PURE__ */ React5.createElement("p", null, "Run from this project with MARKETING_MCP_USER set to the agent account. Start with marketing_docs and marketing_context and ask the agent to read returned reviews before proposing changes."))));
}

// resources/js/marketing.jsx
var {
  React: React6,
  inertia: { Link: Link3, Head, router: router3, useForm: useForm4 },
  adminUrl: adminUrl5,
  registerPage: registerPage2,
  ui: { Button: Button4 }
} = admin;
var { useState: useState2 } = React6;
var url2 = (path) => adminUrl5("marketing/" + path);
var titles = {
  overview: "Overview",
  reviews: "Agent reviews",
  business: "Business profile",
  discover: "Discover companies",
  prospects: "Prospects",
  competitors: "Competitors",
  insights: "Insights",
  "content-ideas": "Content ideas",
  campaigns: "Campaigns",
  performance: "Performance"
};
function Go({ to: to2, children, primary = false }) {
  return /* @__PURE__ */ React6.createElement(Link3, { className: primary ? "me-action" : "me-link", href: url2(to2) }, children);
}
function Header({ title, detail, children }) {
  return /* @__PURE__ */ React6.createElement("header", null, /* @__PURE__ */ React6.createElement("div", null, /* @__PURE__ */ React6.createElement("h1", null, title), /* @__PURE__ */ React6.createElement("p", null, detail)), /* @__PURE__ */ React6.createElement("div", { className: "me-actions" }, children));
}
function Errors({ form }) {
  const errors = Object.values(form.errors);
  return errors.length ? /* @__PURE__ */ React6.createElement("div", { role: "alert" }, errors.join(" ")) : null;
}
function Field({
  form,
  name,
  label,
  type = "text",
  options,
  placeholder,
  required = false,
  wide = false
}) {
  const props = {
    name,
    list: name === "segment" ? "me-segments" : void 0,
    step: type === "number" ? "any" : void 0,
    min: type === "number" ? 0 : void 0,
    required,
    placeholder: placeholder ?? {
      name: "Your company",
      offer: "Products or services and the outcome they deliver",
      audience: "Industries, locations, company size and decision makers",
      advantage: "What makes your offer different?",
      proof: "Customer results, testimonials or credentials",
      market: "Unmet needs and where to find potential buyers",
      company: "Company name",
      contact: "Full name",
      need: "What is blocking them today?",
      strategy: "What would you offer and how would you follow up?",
      title: "e.g. Spring referrals",
      body: "Write your message or use a starter template."
    }[name],
    "aria-invalid": !!form.errors[name],
    value: form.data[name] ?? "",
    onChange: (e) => form.setData(name, e.target.value)
  };
  return /* @__PURE__ */ React6.createElement("label", { className: wide ? "me-wide" : "" }, label, required ? " *" : "", options ? /* @__PURE__ */ React6.createElement("select", { ...props }, options.map((v) => /* @__PURE__ */ React6.createElement("option", { key: v, value: v }, v || "Select\u2026"))) : type === "area" ? /* @__PURE__ */ React6.createElement(
    "textarea",
    {
      rows: name === "body" || name === "evidence" ? 7 : 3,
      ...props
    }
  ) : /* @__PURE__ */ React6.createElement("input", { type, ...props }), form.errors[name] && /* @__PURE__ */ React6.createElement("small", { className: "me-error" }, form.errors[name]));
}
function Pager({ records }) {
  return records.last_page > 1 ? /* @__PURE__ */ React6.createElement("footer", null, records.prev_page_url && /* @__PURE__ */ React6.createElement(Link3, { href: records.prev_page_url }, "\u2190 Previous"), " ", "Page ", records.current_page, " of ", records.last_page, " ", records.next_page_url && /* @__PURE__ */ React6.createElement(Link3, { href: records.next_page_url }, "Next \u2192")) : null;
}
var paths = {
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
  clock: "M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0 M12 7v5l3 2"
};
function Icon({ name, size = 18 }) {
  return /* @__PURE__ */ React6.createElement(
    "svg",
    {
      "aria-hidden": "true",
      width: size,
      height: size,
      viewBox: "0 0 24 24",
      fill: "none",
      stroke: "currentColor",
      strokeWidth: "1.8",
      strokeLinecap: "round",
      strokeLinejoin: "round"
    },
    /* @__PURE__ */ React6.createElement("path", { d: paths[name] })
  );
}
function Cover() {
  return /* @__PURE__ */ React6.createElement(
    "svg",
    {
      "aria-hidden": "true",
      className: "me-art",
      viewBox: "0 0 320 200",
      fill: "none"
    },
    /* @__PURE__ */ React6.createElement("defs", null, /* @__PURE__ */ React6.createElement("linearGradient", { id: "me-paper", x2: "1", y2: "1" }, /* @__PURE__ */ React6.createElement("stop", { stopColor: "#fff" }), /* @__PURE__ */ React6.createElement("stop", { offset: "1", stopColor: "#e9efff" })), /* @__PURE__ */ React6.createElement("linearGradient", { id: "me-blue", x2: "1", y2: "1" }, /* @__PURE__ */ React6.createElement("stop", { stopColor: "#799aff" }), /* @__PURE__ */ React6.createElement("stop", { offset: "1", stopColor: "#3444dc" }))),
    /* @__PURE__ */ React6.createElement("g", { stroke: "#9eb4f9", opacity: ".6", strokeDasharray: "4 5" }, /* @__PURE__ */ React6.createElement(
      "ellipse",
      {
        cx: "161",
        cy: "103",
        rx: "149",
        ry: "67",
        transform: "rotate(-18 161 103)"
      }
    ), /* @__PURE__ */ React6.createElement("circle", { cx: "159", cy: "103", r: "95" })),
    /* @__PURE__ */ React6.createElement("g", { transform: "rotate(11 170 100)" }, /* @__PURE__ */ React6.createElement(
      "rect",
      {
        x: "92",
        y: "38",
        width: "157",
        height: "117",
        rx: "14",
        fill: "url(#me-blue)"
      }
    ), /* @__PURE__ */ React6.createElement(
      "path",
      {
        stroke: "#a2b6ff",
        strokeWidth: "6",
        strokeLinecap: "round",
        d: "M111 56h45"
      }
    )),
    /* @__PURE__ */ React6.createElement("g", { transform: "rotate(-9 146 106)" }, /* @__PURE__ */ React6.createElement(
      "rect",
      {
        x: "60",
        y: "55",
        width: "175",
        height: "113",
        rx: "14",
        fill: "#7e92db",
        opacity: ".22"
      }
    ), /* @__PURE__ */ React6.createElement(
      "rect",
      {
        x: "60",
        y: "49",
        width: "175",
        height: "113",
        rx: "14",
        fill: "url(#me-paper)",
        stroke: "#afc3ff"
      }
    ), /* @__PURE__ */ React6.createElement("circle", { cx: "98", cy: "87", r: "22", fill: "#dce6ff" }), /* @__PURE__ */ React6.createElement("circle", { cx: "98", cy: "81", r: "7", fill: "#627bf5" }), /* @__PURE__ */ React6.createElement("path", { d: "M85 100a13 11 0 0 1 26 0q-13 12-26 0", fill: "#627bf5" }), /* @__PURE__ */ React6.createElement(
      "path",
      {
        d: "M136 79h69",
        stroke: "#627bf5",
        strokeWidth: "8",
        strokeLinecap: "round"
      }
    ), /* @__PURE__ */ React6.createElement(
      "path",
      {
        d: "M136 95h45M81 128h123M81 142h72",
        stroke: "#c2d1f8",
        strokeWidth: "6",
        strokeLinecap: "round"
      }
    )),
    /* @__PURE__ */ React6.createElement(
      "circle",
      {
        cx: "216",
        cy: "137",
        r: "27",
        fill: "#0baa86",
        stroke: "white",
        strokeWidth: "5"
      }
    ),
    /* @__PURE__ */ React6.createElement(
      "path",
      {
        d: "M205 137l8 8 15-17",
        stroke: "white",
        strokeWidth: "5",
        strokeLinecap: "round",
        strokeLinejoin: "round"
      }
    ),
    /* @__PURE__ */ React6.createElement(
      "path",
      {
        d: "M52 23q2 13 14 14-12 1-14 14-2-13-14-14 12-1 14-14M267 95q1 9 10 10-9 1-10 10-1-9-10-10 9-1 10-10",
        fill: "#6781fa"
      }
    ),
    /* @__PURE__ */ React6.createElement("circle", { cx: "35", cy: "151", r: "4", fill: "#15b59e" })
  );
}
function Empty({ icon, title, children }) {
  return /* @__PURE__ */ React6.createElement("div", { className: "me-empty" }, /* @__PURE__ */ React6.createElement("span", { className: "me-symbol" }, /* @__PURE__ */ React6.createElement(Icon, { name: icon, size: 24 })), /* @__PURE__ */ React6.createElement("h2", null, title), /* @__PURE__ */ React6.createElement("p", null, children));
}
var { usePage: usePage4 } = admin.inertia;
var number2 = (n) => Number(n).toLocaleString(void 0, { maximumFractionDigits: 2 });
function Plan({ data }) {
  const { revenue_goal, deal_value, close_rate, budget, capacity, currency } = data;
  if (!(revenue_goal > 0 && deal_value > 0 && close_rate > 0 && close_rate <= 100))
    return /* @__PURE__ */ React6.createElement("p", { className: "me-wide" }, "Enter a sales target, average contract and close rate to estimate the required pipeline.");
  const wins = Math.ceil(revenue_goal / deal_value), leads = Math.ceil(wins * 100 / close_rate);
  return /* @__PURE__ */ React6.createElement("div", { className: "me-wide me-notice" }, /* @__PURE__ */ React6.createElement("b", null, "Monthly targets"), /* @__PURE__ */ React6.createElement("p", null, number2(wins), " new customers require about ", number2(leads), " ", "qualified leads at a ", close_rate, "% close rate."), budget != null && budget !== "" && /* @__PURE__ */ React6.createElement("p", null, "Planned spend per qualified lead \xB7 ", currency?.toUpperCase(), " ", number2(budget / leads), ". Per new customer \xB7", " ", currency?.toUpperCase(), " ", number2(budget / wins), "."), capacity != null && capacity !== "" && capacity < wins && /* @__PURE__ */ React6.createElement("strong", null, "Capacity is short by ", wins - capacity, " customers. Review price, capacity or the sales goal before increasing spend."));
}
function Strategy({ form, kind }) {
  const { strategyFields, business, segmentOptions, samples } = usePage4().props;
  const suggestions = new Set(
    [
      business?.segment,
      ...segmentOptions || [],
      ...(samples || []).map((a) => a.segment)
    ].filter(Boolean)
  );
  return /* @__PURE__ */ React6.createElement(React6.Fragment, null, /* @__PURE__ */ React6.createElement("datalist", { id: "me-segments" }, [...suggestions].map((s) => /* @__PURE__ */ React6.createElement("option", { value: s, key: s }))), Object.entries(strategyFields[kind]).map(
    ([heading, fields], index) => {
      const names = Object.keys(fields), filled = names.filter(
        (key) => String(form.data[key] ?? "").trim()
      ).length;
      const hasError = names.some((key) => form.errors[key]);
      return /* @__PURE__ */ React6.createElement(
        "details",
        {
          key: heading,
          className: "me-research",
          open: hasError || index === 0
        },
        /* @__PURE__ */ React6.createElement("summary", null, heading, " ", /* @__PURE__ */ React6.createElement("small", null, filled, " / ", names.length)),
        /* @__PURE__ */ React6.createElement("section", { className: "me-grid" }, kind === "prospects" && index === 0 && business && /* @__PURE__ */ React6.createElement("div", { className: "me-notice me-wide" }, /* @__PURE__ */ React6.createElement("b", null, "Compare with your ideal customer"), /* @__PURE__ */ React6.createElement("p", null, business.must_have || business.audience), business.avoid && /* @__PURE__ */ React6.createElement("span", null, "Exclude \xB7 ", business.avoid)), Object.entries(fields).map(
          ([key, [label, example, type]]) => {
            const numeric = [
              "money",
              "positive",
              "integer",
              "rate",
              "count"
            ].includes(type);
            return /* @__PURE__ */ React6.createElement(
              Field,
              {
                key,
                form,
                name: key,
                label,
                placeholder: example,
                options: Array.isArray(type) ? ["", ...type] : void 0,
                type: numeric ? "number" : [
                  "area",
                  "url",
                  "date"
                ].includes(type) ? type : "text"
              }
            );
          }
        ), kind === "business" && names.includes("budget") && /* @__PURE__ */ React6.createElement(Plan, { data: form.data }), kind === "campaigns" && /* @__PURE__ */ React6.createElement("div", { className: "me-wide" }, /* @__PURE__ */ React6.createElement("small", null, "Leave the segment empty to include all segments. Only eligible prospects can receive email.")))
      );
    }
  ), /* @__PURE__ */ React6.createElement("section", null, /* @__PURE__ */ React6.createElement(
    AdditionalFields,
    {
      rows: form.data.additional_fields,
      errors: form.errors,
      onChange: (rows) => form.setData("additional_fields", rows)
    }
  )));
}
function StrategyOverview({ actions, segments, business }) {
  const today = (/* @__PURE__ */ new Date()).toLocaleDateString("sv-SE");
  return /* @__PURE__ */ React6.createElement(React6.Fragment, null, actions.length > 0 && /* @__PURE__ */ React6.createElement("section", null, /* @__PURE__ */ React6.createElement("div", { className: "me-heading" }, /* @__PURE__ */ React6.createElement("h2", null, "Next actions"), /* @__PURE__ */ React6.createElement(Go, { to: "prospects" }, "All prospects")), actions.map((a) => /* @__PURE__ */ React6.createElement(
    Link3,
    {
      key: a.id,
      className: "me-row",
      href: url2("prospects?edit=" + a.id)
    },
    /* @__PURE__ */ React6.createElement("div", null, /* @__PURE__ */ React6.createElement("b", null, a.company), /* @__PURE__ */ React6.createElement("p", null, a.next_action)),
    /* @__PURE__ */ React6.createElement(
      "span",
      {
        className: a.follow_up < today ? "me-error" : "me-tag"
      },
      a.follow_up < today ? "Overdue \xB7 " : a.follow_up === today ? "Today \xB7 " : "",
      a.follow_up
    )
  ))), business?.revenue_goal > 0 && /* @__PURE__ */ React6.createElement("section", null, /* @__PURE__ */ React6.createElement("div", { className: "me-heading" }, /* @__PURE__ */ React6.createElement("h2", null, "Acquisition plan"), /* @__PURE__ */ React6.createElement(Go, { to: "business" }, "Edit plan")), /* @__PURE__ */ React6.createElement(Plan, { data: business })), segments.length > 0 && /* @__PURE__ */ React6.createElement("section", null, /* @__PURE__ */ React6.createElement("h2", null, "Pipeline by segment"), /* @__PURE__ */ React6.createElement("p", null, "Current stages across all non-archived prospects."), segments.map((s) => /* @__PURE__ */ React6.createElement(GoSegment, { key: s.segment, item: s }))));
}
function GoSegment({ item: s }) {
  return /* @__PURE__ */ React6.createElement(
    Link3,
    {
      className: "me-row",
      href: url2("prospects?segment=" + encodeURIComponent(s.segment))
    },
    /* @__PURE__ */ React6.createElement("b", null, s.segment),
    /* @__PURE__ */ React6.createElement("span", null, s.total, " prospects \xB7 ", s.qualified, " qualified \xB7 ", s.wins, " won"),
    /* @__PURE__ */ React6.createElement(Icon, { name: "right" })
  );
}
function Outcomes({ campaign: c, business }) {
  const f = useForm4(
    c.outcomes || {
      as_of: (/* @__PURE__ */ new Date()).toLocaleDateString("sv-SE"),
      spend: "",
      "Qualified leads": "",
      Meetings: "",
      "New customers": "",
      learning: ""
    }
  );
  const metric = c.metric || "Qualified leads";
  const leads = Number(f.data["Qualified leads"]);
  const customers = Number(f.data["New customers"]);
  const plannedWins = business?.deal_value > 0 ? Math.ceil(business.revenue_goal / business.deal_value) : 0;
  const plannedLeads = business?.close_rate > 0 ? Math.ceil(plannedWins * 100 / business.close_rate) : 0;
  const qty = f.data[metric], budget = c.spend_limit;
  return /* @__PURE__ */ React6.createElement("details", { className: "me-results" }, /* @__PURE__ */ React6.createElement("summary", null, c.outcomes ? metric + " \xB7 " + c.outcomes[metric] + (c.target ? " / " + c.target : "") + " \xB7 " + c.outcomes.as_of : "Record results"), /* @__PURE__ */ React6.createElement(
    "form",
    {
      onSubmit: (e) => {
        e.preventDefault();
        f.post(url2("campaigns/" + c.id + "/outcomes"), {
          preserveScroll: true
        });
      }
    },
    /* @__PURE__ */ React6.createElement("p", null, "Update cumulative totals from your sales or ad platform. Saving replaces the previous totals."),
    /* @__PURE__ */ React6.createElement("div", { className: "me-grid" }, [
      "as_of",
      "spend",
      "Qualified leads",
      "Meetings",
      "New customers"
    ].map((key) => /* @__PURE__ */ React6.createElement(
      Field,
      {
        key,
        name: key,
        type: key === "as_of" ? "date" : "number",
        form: f,
        required: true,
        label: key === "as_of" ? "Results through" : key === "spend" ? "Total spend" : key
      }
    ))),
    /* @__PURE__ */ React6.createElement("div", { className: "me-notice" }, /* @__PURE__ */ React6.createElement("b", null, metric, " \xB7 ", qty || 0, c.target ? " / " + c.target : ""), qty > 0 && f.data.spend !== "" && /* @__PURE__ */ React6.createElement("p", null, "Cost per result \xB7 ", business?.currency, " ", number2(f.data.spend / qty)), leads > 0 && f.data.spend !== "" && plannedLeads > 0 && business.budget != null && /* @__PURE__ */ React6.createElement("p", null, "Cost per qualified lead \xB7", " ", number2(f.data.spend / leads), " against", " ", number2(business.budget / plannedLeads), " ", "planned.", " ", f.data.spend / leads > business.budget / plannedLeads ? "Check targeting and the offer before increasing spend." : ""), customers > 0 && f.data.spend !== "" && /* @__PURE__ */ React6.createElement("p", null, "Acquisition cost per customer \xB7", " ", number2(f.data.spend / customers)), c.target && qty !== "" && /* @__PURE__ */ React6.createElement("p", null, qty >= Number(c.target) ? "Target reached" : c.target - qty + " more needed"), budget != null && budget !== "" && Number(f.data.spend) > Number(budget) && /* @__PURE__ */ React6.createElement("p", null, "Spend exceeds the campaign budget."), c.decision_rule && /* @__PURE__ */ React6.createElement("p", null, "Decision rule \xB7 ", c.decision_rule)),
    /* @__PURE__ */ React6.createElement(
      Field,
      {
        name: "learning",
        type: "area",
        label: "What worked and what will you change?",
        form: f
      }
    ),
    /* @__PURE__ */ React6.createElement(Errors, { form: f }),
    /* @__PURE__ */ React6.createElement(Button4, { disabled: f.processing }, "Save results")
  ));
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
  segments
}) {
  const total = Object.values(counts).reduce((n, v) => n + Number(v), 0) - Number(counts.Archived || 0);
  const steps = [
    [
      !!business,
      "Set up your business profile",
      "Describe your offer and who you want to reach.",
      "business",
      "Set up profile"
    ],
    [
      !!total,
      "Add your first prospect",
      "Find a company or add one from your network.",
      "prospects?new=1",
      "Add prospect"
    ],
    [
      !!campaignCount,
      "Create a campaign",
      "Draft an email or ad and preview the personalized copy.",
      "campaigns?new=Email",
      "Create campaign"
    ]
  ];
  const next = steps.find(([done2]) => !done2);
  const done = steps.filter(([ok]) => ok).length;
  const metrics = [
    ["users", "Prospects", total, "prospects"],
    [
      "target",
      "Qualified",
      counts.Qualified || 0,
      "prospects?stage=Qualified"
    ],
    ["mail", "Email eligible", eligible, "prospects?stage=Eligible"],
    ["trophy", "Won", counts.Won || 0, "prospects?stage=Won"]
  ];
  const statuses = {
    queued: "Queued",
    sending: "Sending",
    accepted: "Accepted",
    skipped: "Skipped",
    failed: "Failed"
  };
  return /* @__PURE__ */ React6.createElement(React6.Fragment, null, /* @__PURE__ */ React6.createElement(
    Header,
    {
      title: "Overview",
      detail: business?.name || "Your prospects, pipeline and outreach."
    },
    /* @__PURE__ */ React6.createElement(Link3, { className: "me-outline", href: url2("discover") }, /* @__PURE__ */ React6.createElement(Icon, { name: "search", size: 16 }), "Discover"),
    /* @__PURE__ */ React6.createElement(Go, { primary: true, to: "prospects?new=1" }, /* @__PURE__ */ React6.createElement(Icon, { name: "plus" }), "Add prospect")
  ), pendingReviews > 0 && /* @__PURE__ */ React6.createElement("div", { className: "me-notice me-heading" }, /* @__PURE__ */ React6.createElement("b", null, pendingReviews, " agent", " ", pendingReviews === 1 ? "proposal" : "proposals", " ready for review"), /* @__PURE__ */ React6.createElement(Go, { primary: true, to: "reviews" }, "Review changes ", /* @__PURE__ */ React6.createElement(Icon, { name: "arrow" }))), dueInsights > 0 && /* @__PURE__ */ React6.createElement("div", { className: "me-notice me-heading" }, /* @__PURE__ */ React6.createElement("b", null, dueInsights, " ", dueInsights === 1 ? "insight is" : "insights are", " due for a check"), /* @__PURE__ */ React6.createElement(Go, { to: "insights?show=due" }, "Check now \u2192")), next && /* @__PURE__ */ React6.createElement("section", { className: "me-banner" }, /* @__PURE__ */ React6.createElement("div", null, /* @__PURE__ */ React6.createElement("small", null, "GETTING STARTED"), /* @__PURE__ */ React6.createElement("h2", null, next[1]), /* @__PURE__ */ React6.createElement("p", null, next[2]), /* @__PURE__ */ React6.createElement(Go, { primary: true, to: next[3] }, next[4], " ", /* @__PURE__ */ React6.createElement(Icon, { name: "arrow", size: 16 }))), /* @__PURE__ */ React6.createElement(Cover, null)), /* @__PURE__ */ React6.createElement("div", { className: "me-metrics" }, metrics.map(([icon, label, n, path]) => /* @__PURE__ */ React6.createElement(Link3, { key: icon, href: url2(path) }, /* @__PURE__ */ React6.createElement("div", null, /* @__PURE__ */ React6.createElement("span", null, label), /* @__PURE__ */ React6.createElement("strong", null, n)), /* @__PURE__ */ React6.createElement("span", { className: "me-symbol tone-" + icon }, /* @__PURE__ */ React6.createElement(Icon, { name: icon, size: 20 }))))), /* @__PURE__ */ React6.createElement("div", { className: "me-grid" }, /* @__PURE__ */ React6.createElement("section", null, /* @__PURE__ */ React6.createElement("div", { className: "me-heading" }, /* @__PURE__ */ React6.createElement("h2", null, "Prospect pipeline"), /* @__PURE__ */ React6.createElement(Go, { to: "prospects" }, "View all ", /* @__PURE__ */ React6.createElement(Icon, { name: "arrow", size: 15 }))), stages.filter((s) => s !== "Archived").map((stage) => /* @__PURE__ */ React6.createElement(
    Link3,
    {
      key: stage,
      className: "me-stage",
      href: url2("prospects?stage=" + stage)
    },
    /* @__PURE__ */ React6.createElement("span", null, stage),
    /* @__PURE__ */ React6.createElement("div", null, /* @__PURE__ */ React6.createElement(
      "i",
      {
        className: "stage-" + stage,
        style: {
          width: (counts[stage] || 0) * 100 / Math.max(1, total) + "%"
        }
      }
    )),
    /* @__PURE__ */ React6.createElement("b", null, counts[stage] || 0)
  ))), next ? /* @__PURE__ */ React6.createElement("section", null, /* @__PURE__ */ React6.createElement("div", { className: "me-heading" }, /* @__PURE__ */ React6.createElement("h2", null, "Setup checklist"), /* @__PURE__ */ React6.createElement("small", null, done, " of 3 complete")), steps.map(([ok, title, detail, href], i) => /* @__PURE__ */ React6.createElement(
    Link3,
    {
      className: "me-step",
      key: title,
      href: url2(
        ok ? [
          "business",
          "prospects",
          "campaigns"
        ][i] : href
      )
    },
    /* @__PURE__ */ React6.createElement(
      "span",
      {
        className: ok ? "is-done" : next[1] === title ? "is-next" : ""
      },
      ok ? /* @__PURE__ */ React6.createElement(Icon, { name: "check", size: 16 }) : i + 1
    ),
    title,
    /* @__PURE__ */ React6.createElement(Icon, { name: "right", size: 15 })
  ))) : /* @__PURE__ */ React6.createElement(Activity, { activity, statuses })), /* @__PURE__ */ React6.createElement(
    StrategyOverview,
    {
      actions,
      segments,
      business
    }
  ), recent.length > 0 && /* @__PURE__ */ React6.createElement("section", null, /* @__PURE__ */ React6.createElement("div", { className: "me-heading" }, /* @__PURE__ */ React6.createElement("h2", null, "Recently updated"), /* @__PURE__ */ React6.createElement(Icon, { name: "clock" })), recent.map((r) => /* @__PURE__ */ React6.createElement(
    Link3,
    {
      className: "me-row",
      href: url2(r.kind + "?edit=" + r.id),
      key: r.id
    },
    /* @__PURE__ */ React6.createElement("span", { className: "me-initial" }, r.company[0]),
    /* @__PURE__ */ React6.createElement("b", null, r.company),
    /* @__PURE__ */ React6.createElement("span", { className: "me-tag" }, r.kind === "competitors" ? "Competitor" : r.stage),
    /* @__PURE__ */ React6.createElement("time", null, new Date(r.updated_at).toLocaleDateString(
      void 0,
      { day: "numeric", month: "short" }
    )),
    /* @__PURE__ */ React6.createElement(Icon, { name: "right", size: 16 })
  ))), next && Object.keys(activity).length > 0 && /* @__PURE__ */ React6.createElement(Activity, { activity, statuses }));
}
function Activity({ activity, statuses }) {
  return /* @__PURE__ */ React6.createElement("section", null, /* @__PURE__ */ React6.createElement("div", { className: "me-heading" }, /* @__PURE__ */ React6.createElement("h2", null, "Email activity"), /* @__PURE__ */ React6.createElement(Go, { to: "campaigns" }, "Campaigns ", /* @__PURE__ */ React6.createElement(Icon, { name: "arrow", size: 15 }))), Object.entries(statuses).map(([id, label]) => /* @__PURE__ */ React6.createElement("div", { key: id, className: "me-status" }, label, /* @__PURE__ */ React6.createElement("b", null, activity[id] || 0))), /* @__PURE__ */ React6.createElement("p", null, "Accepted by the mail server. Delivery and opens aren\u2019t tracked."));
}
function Business({ business }) {
  const f = useForm4(business || {});
  return /* @__PURE__ */ React6.createElement(React6.Fragment, null, /* @__PURE__ */ React6.createElement(
    Header,
    {
      title: "Business profile",
      detail: "Give your team and connected AI agents a shared brief."
    }
  ), /* @__PURE__ */ React6.createElement(
    "form",
    {
      onSubmit: (e) => {
        e.preventDefault();
        f.post(url2("business"), {
          onSuccess: () => {
            if (!business) router3.get(url2("overview"));
          }
        });
      }
    },
    /* @__PURE__ */ React6.createElement("section", { className: "me-grid" }, /* @__PURE__ */ React6.createElement(
      Field,
      {
        form: f,
        name: "name",
        label: "Business name",
        required: true
      }
    ), /* @__PURE__ */ React6.createElement(
      Field,
      {
        form: f,
        name: "website",
        label: "Primary website",
        type: "url",
        placeholder: "https://"
      }
    ), /* @__PURE__ */ React6.createElement(
      ProfileLinks,
      {
        links: f.data.links,
        primary: f.data.website,
        errors: f.errors,
        onChange: (links) => f.setData("links", links)
      }
    ), Object.entries({
      offer: "What do you offer?",
      audience: "Ideal customer and demographics",
      advantage: "Why choose you?",
      proof: "Reputation and results",
      market: "Market gaps and channels"
    }).map(([k, label]) => /* @__PURE__ */ React6.createElement(
      Field,
      {
        key: k,
        form: f,
        name: k,
        label,
        type: "area",
        required: ["offer", "audience"].includes(k),
        wide: k === "market"
      }
    ))),
    /* @__PURE__ */ React6.createElement(Strategy, { form: f, kind: "business" }),
    /* @__PURE__ */ React6.createElement(Errors, { form: f }),
    /* @__PURE__ */ React6.createElement("div", { className: "me-actions" }, /* @__PURE__ */ React6.createElement(Button4, { disabled: f.processing }, f.processing ? "Saving\u2026" : "Save profile"), business && /* @__PURE__ */ React6.createElement(Go, { to: "overview" }, "Back to overview"))
  ));
}
function Editor({ record, kind, stages, cancel }) {
  const prospect = kind === "prospects";
  const f = useForm4({
    kind,
    stage: "New",
    ...record,
    consent: record.suppressed ? "" : record.consent || "",
    opt_in: record.consented_at && !record.suppressed ? true : void 0
  });
  const fields = prospect ? {
    condition: "Current situation",
    need: "Problem to solve",
    goal: "Desired outcome",
    channel: "How to reach them",
    strategy: "Outreach strategy"
  } : {
    offer: "Offer and pricing",
    strength: "Strengths",
    weakness: "Weaknesses",
    gap: "Opportunity to differentiate"
  };
  return /* @__PURE__ */ React6.createElement(
    "form",
    {
      onSubmit: (e) => {
        e.preventDefault();
        f.transform((d) => {
          const data = { ...d };
          if (!data.opt_in) {
            delete data.opt_in;
            data.consent = null;
          }
          return data;
        });
        f.post(url2("accounts" + (record.id ? "/" + record.id : "")), {
          onSuccess: cancel
        });
      }
    },
    /* @__PURE__ */ React6.createElement(
      Header,
      {
        title: (record.id ? "Edit " : "Add ") + (prospect ? "prospect" : "competitor"),
        detail: record.id ? record.company : "Start with the company name. You can add research later."
      },
      /* @__PURE__ */ React6.createElement(Button4, { type: "button", variant: "outline", onClick: cancel }, "Cancel"),
      /* @__PURE__ */ React6.createElement(Button4, { type: "submit", disabled: f.processing }, f.processing ? "Saving\u2026" : "Save " + (prospect ? "prospect" : "competitor"))
    ),
    /* @__PURE__ */ React6.createElement("section", { className: "me-grid" }, /* @__PURE__ */ React6.createElement(Field, { form: f, name: "company", label: "Company", required: true }), /* @__PURE__ */ React6.createElement(
      Field,
      {
        form: f,
        name: "website",
        label: "Primary website",
        type: "url",
        placeholder: "https://"
      }
    ), prospect && /* @__PURE__ */ React6.createElement(React6.Fragment, null, /* @__PURE__ */ React6.createElement(Field, { form: f, name: "contact", label: "Contact name" }), /* @__PURE__ */ React6.createElement(
      Field,
      {
        form: f,
        name: "stage",
        label: "Stage",
        options: stages
      }
    ), /* @__PURE__ */ React6.createElement("label", null, "Email", /* @__PURE__ */ React6.createElement(
      "input",
      {
        type: "email",
        value: f.data.email || "",
        onChange: (e) => f.setData({
          ...f.data,
          email: e.target.value,
          opt_in: false,
          consent: ""
        })
      }
    )), /* @__PURE__ */ React6.createElement("div", null, record.suppressed && record.email === f.data.email ? /* @__PURE__ */ React6.createElement("p", null, "Unsubscribed. Email is blocked.") : /* @__PURE__ */ React6.createElement(React6.Fragment, null, /* @__PURE__ */ React6.createElement("label", null, /* @__PURE__ */ React6.createElement(
      "input",
      {
        type: "checkbox",
        checked: !!f.data.opt_in,
        disabled: !f.data.email,
        onChange: (e) => f.setData(
          "opt_in",
          e.target.checked
        )
      }
    ), " ", "Confirmed marketing opt-in"), f.data.opt_in && /* @__PURE__ */ React6.createElement(
      Field,
      {
        form: f,
        name: "consent",
        label: "Proof of consent, source and date",
        required: true
      }
    )))), /* @__PURE__ */ React6.createElement(
      ProfileLinks,
      {
        links: f.data.links,
        primary: f.data.website,
        errors: f.errors,
        onChange: (links) => f.setData("links", links)
      }
    )),
    prospect && record.recommendation && /* @__PURE__ */ React6.createElement("div", { className: "me-notice" }, /* @__PURE__ */ React6.createElement("b", null, "Last saved assessment \xB7 ", record.recommendation), /* @__PURE__ */ React6.createElement("p", null, "Based on fit, problem evidence, buying window, budget and access to the decision maker. Save changes to reassess.")),
    /* @__PURE__ */ React6.createElement(Strategy, { form: f, kind }),
    /* @__PURE__ */ React6.createElement(
      "details",
      {
        className: "me-research",
        open: !!record.id || !!record.evidence
      },
      /* @__PURE__ */ React6.createElement("summary", null, "Research &", " ", prospect ? "outreach strategy" : "competitive analysis"),
      /* @__PURE__ */ React6.createElement("section", { className: "me-grid" }, Object.entries(fields).map(([k, label]) => /* @__PURE__ */ React6.createElement(
        Field,
        {
          key: k,
          form: f,
          name: k,
          label,
          type: "area",
          wide: k === "strategy"
        }
      )), /* @__PURE__ */ React6.createElement(
        Field,
        {
          form: f,
          name: "evidence",
          label: "Research notes and sources",
          type: "area",
          wide: true
        }
      ))
    ),
    /* @__PURE__ */ React6.createElement(Errors, { form: f }),
    /* @__PURE__ */ React6.createElement("div", { className: "me-actions" }, /* @__PURE__ */ React6.createElement(Button4, { type: "submit", disabled: f.processing }, f.processing ? "Saving\u2026" : "Save " + (prospect ? "prospect" : "competitor")), /* @__PURE__ */ React6.createElement(Button4, { type: "button", variant: "outline", onClick: cancel }, "Cancel"))
  );
}
function Accounts({ page, records, filters, edit, stages, segmentOptions }) {
  const [record, set] = useState2(
    edit || (new URLSearchParams(location.search).has("new") ? {} : null)
  );
  const prospect = page === "prospects";
  const type = prospect ? "prospect" : "competitor";
  const [query, update] = useState2(filters.q || "");
  const [stage, select] = useState2(filters.stage || "");
  const [segment, chooseSegment] = useState2(filters.segment || "");
  const filtered = filters.q || filters.stage || filters.segment;
  function search(stageValue = stage, segmentValue = segment) {
    router3.get(
      url2(page),
      {
        q: query || void 0,
        stage: stageValue || void 0,
        segment: segmentValue || void 0
      },
      { preserveScroll: true }
    );
  }
  if (record)
    return /* @__PURE__ */ React6.createElement(
      Editor,
      {
        kind: page,
        record,
        stages,
        cancel: () => {
          set(null);
          if (location.search.includes("edit=") || location.search.includes("new="))
            router3.get(url2(page));
        }
      }
    );
  return /* @__PURE__ */ React6.createElement(React6.Fragment, null, /* @__PURE__ */ React6.createElement(
    Header,
    {
      title: titles[page],
      detail: prospect ? "Track customer needs, contact details and qualification." : "Compare offers and find gaps in the market."
    },
    /* @__PURE__ */ React6.createElement(Link3, { className: "me-outline", href: url2("discover") }, /* @__PURE__ */ React6.createElement(Icon, { name: "search", size: 16 }), "Discover"),
    /* @__PURE__ */ React6.createElement(Button4, { onClick: () => set({}) }, /* @__PURE__ */ React6.createElement(Icon, { name: "plus" }), "Add ", type)
  ), /* @__PURE__ */ React6.createElement("section", { className: "me-table" }, /* @__PURE__ */ React6.createElement(
    "form",
    {
      className: "me-actions me-filter",
      onSubmit: (e) => {
        e.preventDefault();
        search();
      }
    },
    /* @__PURE__ */ React6.createElement(
      "input",
      {
        type: "search",
        "aria-label": "Search",
        name: "q",
        value: query,
        onChange: (e) => update(e.target.value),
        placeholder: prospect ? "Search company, contact or email" : "Search companies"
      }
    ),
    segmentOptions.length > 0 && /* @__PURE__ */ React6.createElement(
      "select",
      {
        "aria-label": "Segment",
        value: segment,
        onChange: (e) => {
          chooseSegment(e.target.value);
          search(stage, e.target.value);
        }
      },
      /* @__PURE__ */ React6.createElement("option", { value: "" }, "All segments"),
      segmentOptions.map((s) => /* @__PURE__ */ React6.createElement("option", { key: s }, s))
    ),
    prospect && /* @__PURE__ */ React6.createElement(
      "select",
      {
        "aria-label": "Stage",
        name: "stage",
        value: stage,
        onChange: (e) => {
          select(e.target.value);
          search(e.target.value);
        }
      },
      /* @__PURE__ */ React6.createElement("option", { value: "" }, "All stages"),
      [...stages, "Eligible"].map((s) => /* @__PURE__ */ React6.createElement("option", { key: s, value: s }, s === "Eligible" ? "Email eligible" : s))
    ),
    /* @__PURE__ */ React6.createElement(Button4, { type: "submit", variant: "outline" }, /* @__PURE__ */ React6.createElement(Icon, { name: "search", size: 16 }), "Search"),
    filtered && /* @__PURE__ */ React6.createElement(Go, { to: page }, "Clear filters")
  ), !records.total ? /* @__PURE__ */ React6.createElement(
    Empty,
    {
      icon: filtered ? "search" : prospect ? "users" : "building",
      title: filtered ? "No matches" : "No " + page + " yet"
    },
    filtered ? "Try a different search or clear your filters." : "Add a " + type + " manually or use Discover to find companies online."
  ) : /* @__PURE__ */ React6.createElement(React6.Fragment, null, /* @__PURE__ */ React6.createElement("div", { className: "me-company me-columns" }, /* @__PURE__ */ React6.createElement("span", null, "Company (", records.total, ")"), /* @__PURE__ */ React6.createElement("span", null, prospect ? "Contact" : "Offer"), /* @__PURE__ */ React6.createElement("span", null, prospect ? "Recommendation" : "Opportunity"), /* @__PURE__ */ React6.createElement("span", null, prospect ? "Stage" : "")), records.data.map((r) => /* @__PURE__ */ React6.createElement(
    "button",
    {
      className: "me-company",
      key: r.id,
      onClick: () => set(r)
    },
    /* @__PURE__ */ React6.createElement("span", null, /* @__PURE__ */ React6.createElement("span", { className: "me-initial" }, r.company[0]), /* @__PURE__ */ React6.createElement("strong", null, r.company, /* @__PURE__ */ React6.createElement("small", null, r.segment), !!r.links?.length && /* @__PURE__ */ React6.createElement("small", null, r.links.length + (r.website ? 1 : 0), " ", "saved links"))),
    /* @__PURE__ */ React6.createElement("span", null, prospect ? r.contact || r.email || r.channel || "\u2014" : r.offer || "\u2014", /* @__PURE__ */ React6.createElement("small", null, prospect ? r.contact && r.email : r.website)),
    /* @__PURE__ */ React6.createElement("span", null, prospect ? /* @__PURE__ */ React6.createElement(React6.Fragment, null, r.recommendation || r.stage, /* @__PURE__ */ React6.createElement("small", null, r.suppressed ? "Unsubscribed" : r.consented_at ? "Opted in" : "No opt-in")) : r.counter_move || r.gap || "\u2014"),
    /* @__PURE__ */ React6.createElement("span", null, prospect && /* @__PURE__ */ React6.createElement(
      "span",
      {
        className: "me-tag stage-" + r.stage
      },
      r.stage
    ), /* @__PURE__ */ React6.createElement(Icon, { name: "right", size: 16 }))
  )), /* @__PURE__ */ React6.createElement(Pager, { records }))));
}
function plain(text) {
  return (text || "").replace(/!\[[^\]]*\]\([^)]*\)/g, " ").replace(/\[([^\]]*)\]\([^)]*\)/g, "$1").replace(/\[(?:\.{3}|…)\]/g, "\u2026").replace(/^[ \t|:-]+\n?$/gm, "").replace(/^[ \t]*\||\|[ \t]*$/gm, "").replace(/(^|\s)#{1,6}(?=\s)/g, "$1").replace(/\*{2,}|~{2,}|_{2,}|`+/g, " ").replace(/^[ \t]*[*+-][ \t]+/gm, "\u2022 ").replace(/[ \t]+[*|][ \t]+/g, " \xB7 ").replace(/[ \t]+/g, " ").replace(/ ?\n ?/g, "\n").replace(/\n{3,}/g, "\n\n").trim();
}
function Result({ item, page, reading, disabled, onRead, onSave }) {
  const [open, setOpen] = useState2(false);
  const [shown, show2] = useState2(true);
  const text = plain(item.evidence).replace(/\n+/g, " ");
  const long = text.length > 180;
  const saved = { ...item, evidence: page ? plain(page) : text };
  const targets = {
    prospects: "Prospect",
    competitors: "Competitor",
    insights: "Insight",
    content_ideas: "Content idea"
  };
  return /* @__PURE__ */ React6.createElement("section", { className: "me-result" }, /* @__PURE__ */ React6.createElement("h2", null, item.company), /* @__PURE__ */ React6.createElement(
    "a",
    {
      className: "me-link",
      href: item.website,
      title: item.website,
      target: "_blank",
      rel: "noreferrer"
    },
    new URL(item.website).hostname.replace(/^www\./, ""),
    " \u2197"
  ), text && /* @__PURE__ */ React6.createElement("p", { className: open || !long ? "" : "me-clamp" }, text), long && /* @__PURE__ */ React6.createElement(
    "button",
    {
      type: "button",
      className: "me-more",
      "aria-expanded": open,
      onClick: () => setOpen(!open)
    },
    open ? "Show less" : "Show more"
  ), page && shown && /* @__PURE__ */ React6.createElement("pre", { className: "me-page", tabIndex: 0, "aria-label": "Page text" }, plain(page)), /* @__PURE__ */ React6.createElement(
    "button",
    {
      type: "button",
      className: "me-more",
      disabled,
      "aria-expanded": page ? shown : void 0,
      onClick: () => page ? show2(!shown) : onRead()
    },
    reading ? "Reading page\u2026" : page ? shown ? "Hide page text" : "Show page text" : "Read full page"
  ), /* @__PURE__ */ React6.createElement(
    "div",
    {
      className: "me-result-actions",
      role: "group",
      "aria-label": "Save " + item.company + " as"
    },
    /* @__PURE__ */ React6.createElement("small", null, "Save as"),
    Object.entries(targets).map(([kind, label]) => /* @__PURE__ */ React6.createElement(
      Button4,
      {
        key: kind,
        variant: "outline",
        onClick: () => onSave(kind, saved)
      },
      label
    ))
  ));
}
function draftFrom({ kind, company, website, evidence }, statuses) {
  const draft = {
    title: company,
    status: statuses[kind][0],
    links: [{ type: "Source", url: website, label: company.slice(0, 100) }]
  };
  return kind === "insights" ? { ...draft, evidence: evidence.slice(0, 3e3) } : {
    ...draft,
    additional_fields: evidence ? [
      {
        label: "Source excerpt",
        type: "Note",
        value: evidence.slice(0, 2e3),
        source_url: website
      }
    ] : []
  };
}
function Discover(props) {
  const { business, providers, available, results, stages } = props;
  const [provider, choose] = useState2(available[0] || "firecrawl");
  const connected = available.includes(provider);
  const f = useForm4({
    query: business?.search_terms || [business?.segment, business?.location].filter(Boolean).join(" ") || ""
  });
  const [record, set] = useState2(null);
  const [list, save] = useState2(results);
  const [pages, setPages] = useState2({});
  const [reading, setReading] = useState2(null);
  if (["insights", "content_ideas"].includes(record?.kind))
    return /* @__PURE__ */ React6.createElement(
      EditorialEditor,
      {
        ...props,
        page: record.kind.replace("_", "-"),
        kind: record.kind,
        record: draftFrom(record, props.statuses),
        requiredFields: props.requiredFields[record.kind],
        Field,
        Header,
        Errors,
        close: () => set(null)
      }
    );
  if (record?.kind)
    return /* @__PURE__ */ React6.createElement(
      Editor,
      {
        record,
        kind: record.kind,
        stages,
        cancel: () => set(null)
      }
    );
  return /* @__PURE__ */ React6.createElement(React6.Fragment, null, /* @__PURE__ */ React6.createElement(
    Header,
    {
      title: "Discover",
      detail: "Search the web, then save what you find as a prospect, competitor, insight or content idea."
    },
    /* @__PURE__ */ React6.createElement(Go, { to: "prospects?new=1" }, "Add manually")
  ), /* @__PURE__ */ React6.createElement("section", null, !connected && /* @__PURE__ */ React6.createElement("div", { className: "me-notice" }, /* @__PURE__ */ React6.createElement("b", null, "Web search needs a connection"), /* @__PURE__ */ React6.createElement("p", null, "Configure FIRECRAWL_API_KEY or TAVILY_API_KEY in the application environment. You can still add companies manually."), /* @__PURE__ */ React6.createElement("div", { className: "me-actions" }, /* @__PURE__ */ React6.createElement(Go, { to: "prospects?new=1" }, "Add prospect \u2192"), /* @__PURE__ */ React6.createElement(Go, { to: "competitors?new=1" }, "Add competitor \u2192"))), /* @__PURE__ */ React6.createElement(
    "form",
    {
      className: "me-actions",
      onSubmit: (e) => {
        e.preventDefault();
        set(null);
        f.transform((d) => ({ ...d, provider }));
        f.post(url2("discover"), {
          onSuccess: (p) => {
            setPages({});
            save(p.props.results);
          }
        });
      }
    },
    /* @__PURE__ */ React6.createElement(
      "select",
      {
        "aria-label": "Discovery provider",
        disabled: !connected || f.processing,
        value: provider,
        onChange: (e) => {
          choose(e.target.value);
          f.clearErrors();
          set(null);
          save(null);
        }
      },
      Object.entries(providers).map(([id, name]) => /* @__PURE__ */ React6.createElement(
        "option",
        {
          key: id,
          value: id,
          disabled: !available.includes(id)
        },
        name,
        !available.includes(id) && " (API key required)"
      ))
    ),
    /* @__PURE__ */ React6.createElement(
      "input",
      {
        disabled: !connected,
        "aria-label": "Search the web",
        placeholder: "e.g. Independent hotels in Bali",
        required: true,
        value: f.data.query,
        onChange: (e) => f.setData("query", e.target.value)
      }
    ),
    /* @__PURE__ */ React6.createElement(Button4, { disabled: !connected || f.processing }, f.processing ? "Working\u2026" : "Search web")
  ), connected && business && /* @__PURE__ */ React6.createElement("div", { className: "me-actions me-suggestions" }, [
    [
      "Find prospects",
      business.search_terms || [business.segment, business.location].filter(Boolean).join(" ")
    ],
    [
      "Find alternatives",
      [business.offer, business.location].filter(Boolean).join(" ")
    ],
    [
      "Buying signals",
      [business.segment, business.trigger_events].filter(Boolean).join(" ")
    ],
    [
      "Market trends",
      business.segment && [business.segment, business.location, "trends"].filter(Boolean).join(" ")
    ],
    [
      "Audience questions",
      business.segment && business.segment + " common questions"
    ]
  ].filter(([, v]) => v).map(([label, v]) => /* @__PURE__ */ React6.createElement(
    "button",
    {
      type: "button",
      key: label,
      className: "me-tag",
      onClick: () => f.setData("query", v.slice(0, 300))
    },
    label
  ))), /* @__PURE__ */ React6.createElement(Errors, { form: f })), list?.length === 0 && /* @__PURE__ */ React6.createElement("section", null, /* @__PURE__ */ React6.createElement(Empty, { icon: "search", title: "No matches" }, "Try a broader search or remove a location.")), list?.map((r) => /* @__PURE__ */ React6.createElement(
    Result,
    {
      key: r.website,
      item: r,
      page: pages[r.website],
      reading: reading === r.website,
      disabled: f.processing,
      onSave: (kind, item) => {
        set({ ...item, kind });
        window.scrollTo(0, 0);
      },
      onRead: () => {
        setReading(r.website);
        f.transform(() => ({ provider, url: r.website }));
        f.post(url2("discover"), {
          preserveScroll: true,
          onSuccess: (p) => setPages((all) => ({
            ...all,
            [r.website]: p.props.research
          })),
          onFinish: () => setReading(null)
        });
      }
    }
  )));
}
function Preview({ draft, person, business }) {
  const expand = (text) => text.replace(
    /\{(\w+)\}/g,
    (_, key) => (key === "business" ? business?.name : ["cta", "destination"].includes(key) ? draft[key] : [
      "offer",
      "advantage",
      "promise",
      "entry_offer"
    ].includes(key) ? business?.[key] : person?.[key]) || "[" + key + " missing]"
  );
  const subject = expand(draft.subject), body = expand(draft.body);
  return /* @__PURE__ */ React6.createElement("div", null, /* @__PURE__ */ React6.createElement("h2", null, "Preview", person && " \xB7 " + person.company), !person && /* @__PURE__ */ React6.createElement("p", null, "Add a prospect to preview personalized fields."), /* @__PURE__ */ React6.createElement("b", null, subject), /* @__PURE__ */ React6.createElement("pre", null, body), draft.channel === "Email" && /* @__PURE__ */ React6.createElement("p", null, "An unsubscribe link will be added automatically."), draft.channel === "Ad" && /* @__PURE__ */ React6.createElement(
    Button4,
    {
      type: "button",
      variant: "outline",
      onClick: async () => {
        try {
          await navigator.clipboard.writeText(
            subject + "\n" + body
          );
          admin.ui.toast.success("Copied");
        } catch {
          admin.ui.toast.error(
            "Select and copy the preview manually."
          );
        }
      }
    },
    "Copy ad"
  ));
}
function Composer({ draft, variables, business, samples, cancel }) {
  const f = useForm4(draft);
  const [index, select] = useState2(0);
  const people = samples.filter(
    (p) => !f.data.segment || p.segment === f.data.segment.trim()
  );
  const [target, focus] = useState2("body");
  return /* @__PURE__ */ React6.createElement(
    "form",
    {
      onSubmit: (e) => {
        e.preventDefault();
        f.post(url2("campaigns" + (draft.id ? "/" + draft.id : "")), {
          onSuccess: cancel
        });
      }
    },
    /* @__PURE__ */ React6.createElement(
      Header,
      {
        title: "Campaign editor",
        detail: "Save a draft, then review your audience before launching."
      },
      /* @__PURE__ */ React6.createElement(Button4, { type: "button", variant: "outline", onClick: cancel }, "Cancel"),
      /* @__PURE__ */ React6.createElement(Button4, { disabled: f.processing }, "Save draft")
    ),
    /* @__PURE__ */ React6.createElement(Errors, { form: f }),
    /* @__PURE__ */ React6.createElement("section", { className: "me-grid" }, /* @__PURE__ */ React6.createElement(Field, { form: f, name: "title", label: "Campaign name", required: true }), /* @__PURE__ */ React6.createElement(
      Field,
      {
        form: f,
        name: "channel",
        label: "Channel",
        options: ["Email", "Ad"]
      }
    )),
    /* @__PURE__ */ React6.createElement(Strategy, { kind: "campaigns", form: f }),
    business && /* @__PURE__ */ React6.createElement("div", { className: "me-notice" }, /* @__PURE__ */ React6.createElement("b", null, "Offer \xB7 ", business.entry_offer || business.offer), /* @__PURE__ */ React6.createElement("p", null, business.promise || business.advantage), business.proof && /* @__PURE__ */ React6.createElement("p", null, "Proof \xB7 ", business.proof)),
    /* @__PURE__ */ React6.createElement("div", { className: "me-grid" }, /* @__PURE__ */ React6.createElement(
      "section",
      {
        onFocus: (e) => {
          if (["subject", "body"].includes(e.target.name))
            focus(e.target.name);
        }
      },
      /* @__PURE__ */ React6.createElement(
        Field,
        {
          form: f,
          name: "subject",
          label: f.data.channel === "Email" ? "Subject" : "Headline",
          required: true
        }
      ),
      /* @__PURE__ */ React6.createElement(
        Field,
        {
          form: f,
          name: "body",
          label: "Message",
          type: "area",
          required: true
        }
      ),
      /* @__PURE__ */ React6.createElement(
        "button",
        {
          className: "me-link",
          type: "button",
          onClick: () => {
            if ((f.data.body || f.data.subject) && !confirm("Replace the subject and message?"))
              return;
            f.setData({
              ...f.data,
              ...f.data.channel === "Email" ? {
                subject: "A suggestion for {company}",
                body: "Hi {contact},\n\nCould we help with {need}? At {business}, we offer {offer}. Would it help if I sent a short plan for {company}?\n\nBest,\n{business}"
              } : {
                subject: "Ready to reach your goal?",
                body: "{offer} from {business}. {advantage} Learn more today."
              }
            });
          }
        },
        "Use a starter template"
      ),
      /* @__PURE__ */ React6.createElement("p", null, "Insert into ", target),
      /* @__PURE__ */ React6.createElement("div", { className: "me-actions" }, variables.map((k) => /* @__PURE__ */ React6.createElement(
        "button",
        {
          type: "button",
          key: k,
          className: "me-tag",
          onClick: () => {
            const el = document.querySelector(
              '.me [name="' + target + '"]'
            ), pos = el.selectionStart, text = f.data[target];
            f.setData(
              target,
              text.slice(0, pos) + "{" + k + "}" + text.slice(el.selectionEnd)
            );
            requestAnimationFrame(() => {
              el.focus();
              el.setSelectionRange(
                pos + k.length + 2,
                pos + k.length + 2
              );
            });
          }
        },
        "{" + k + "}"
      )))
    ), /* @__PURE__ */ React6.createElement("section", null, people.length > 0 && /* @__PURE__ */ React6.createElement(
      "select",
      {
        "aria-label": "Preview recipient",
        value: index,
        onChange: (e) => select(e.target.value)
      },
      people.map((a, i) => /* @__PURE__ */ React6.createElement("option", { key: a.id, value: i }, a.company))
    ), /* @__PURE__ */ React6.createElement(
      Preview,
      {
        draft: f.data,
        person: people[index] || people[0],
        business
      }
    ))),
    /* @__PURE__ */ React6.createElement(Button4, { type: "submit", disabled: f.processing }, f.processing ? "Saving\u2026" : "Save draft")
  );
}
function LaunchRequest({ request, children }) {
  return /* @__PURE__ */ React6.createElement("div", { className: "me-notice" }, /* @__PURE__ */ React6.createElement("b", null, "An agent asks to send this to ", request.ids.length, " recipients"), /* @__PURE__ */ React6.createElement("p", null, request.agent, " \xB7 ", new Date(request.at).toLocaleString()), /* @__PURE__ */ React6.createElement("pre", null, request.reason), children);
}
function Review({ draft, business, audience: all, live, canSend, cancel }) {
  const audience = all.filter(
    (a) => !draft.segment || a.segment === draft.segment
  );
  const asked = audience.filter(
    (a) => draft.launch_request?.ids.includes(a.id)
  );
  const f = useForm4({
    ids: asked.map((a) => a.id),
    reviews: Object.fromEntries(asked.map((a) => [a.id, a.review])),
    confirm: false,
    version: draft.version
  });
  const [person, show2] = useState2(asked[0] || audience[0]);
  const select = (ids) => f.setData({
    ...f.data,
    ids,
    confirm: false,
    reviews: Object.fromEntries(
      audience.filter((a) => ids.includes(a.id)).map((a) => [a.id, a.review])
    )
  });
  return /* @__PURE__ */ React6.createElement(React6.Fragment, null, /* @__PURE__ */ React6.createElement(
    Header,
    {
      title: draft.title,
      detail: "Only qualified prospects with confirmed consent appear here."
    },
    /* @__PURE__ */ React6.createElement(Button4, { variant: "outline", onClick: cancel }, "Back to campaigns")
  ), draft.launch_request && /* @__PURE__ */ React6.createElement(LaunchRequest, { request: draft.launch_request }, asked.length < draft.launch_request.ids.length && /* @__PURE__ */ React6.createElement("p", null, draft.launch_request.ids.length - asked.length, " of them can no longer receive it and are left out.")), !live && /* @__PURE__ */ React6.createElement("p", null, "Live sending is off. Configure SMTP and enable MARKETING_LIVE_SEND."), !canSend && /* @__PURE__ */ React6.createElement("p", null, "You need campaign launch permission to send."), /* @__PURE__ */ React6.createElement("div", { className: "me-grid" }, /* @__PURE__ */ React6.createElement("section", null, /* @__PURE__ */ React6.createElement("h2", null, f.data.ids.length, " of ", audience.length, " recipients selected"), /* @__PURE__ */ React6.createElement("p", null, "Segment \xB7 ", draft.segment || "All segments"), /* @__PURE__ */ React6.createElement("p", null, "Unsubscribed contacts and prospects marked Mismatch, No need or Budget unavailable are excluded."), audience.length ? /* @__PURE__ */ React6.createElement(
    "button",
    {
      className: "me-link",
      onClick: () => select(
        f.data.ids.length ? [] : audience.slice(0, 500).map((a) => a.id)
      )
    },
    f.data.ids.length ? "Clear selection" : "Select first " + Math.min(500, audience.length)
  ) : /* @__PURE__ */ React6.createElement(Go, { to: "prospects" }, "Review prospects \u2192"), /* @__PURE__ */ React6.createElement("div", { className: "me-list" }, audience.map((a) => /* @__PURE__ */ React6.createElement("div", { className: "me-row", key: a.id }, /* @__PURE__ */ React6.createElement("label", null, /* @__PURE__ */ React6.createElement(
    "input",
    {
      type: "checkbox",
      checked: f.data.ids.includes(a.id),
      onChange: (e) => {
        show2(a);
        select(
          e.target.checked ? [...f.data.ids, a.id] : f.data.ids.filter(
            (id) => id !== a.id
          )
        );
      }
    }
  ), a.company, /* @__PURE__ */ React6.createElement("p", null, a.email)), /* @__PURE__ */ React6.createElement(
    "button",
    {
      className: "me-link",
      onClick: () => show2(a)
    },
    "Preview"
  ))))), /* @__PURE__ */ React6.createElement("section", null, /* @__PURE__ */ React6.createElement(
    Preview,
    {
      draft,
      business,
      person
    }
  ))), /* @__PURE__ */ React6.createElement(Errors, { form: f }), /* @__PURE__ */ React6.createElement("label", null, /* @__PURE__ */ React6.createElement(
    "input",
    {
      type: "checkbox",
      checked: f.data.confirm,
      onChange: (e) => f.setData("confirm", e.target.checked)
    }
  ), " ", "I reviewed this message and the selected recipients."), /* @__PURE__ */ React6.createElement(
    Button4,
    {
      disabled: !live || !canSend || !f.data.confirm || !f.data.ids.length || f.processing,
      onClick: () => f.post(url2("campaigns/" + draft.id + "/launch"), {
        onSuccess: cancel
      })
    },
    "Send to ",
    f.data.ids.length,
    " recipients"
  ));
}
function Campaigns(props) {
  const start = (channel) => ({ title: "", channel, subject: "", body: "" });
  const [draft, set] = useState2(
    () => new URLSearchParams(location.search).get("new") === "Email" ? start("Email") : null
  ), [review, launch] = useState2(null);
  if (review)
    return /* @__PURE__ */ React6.createElement(Review, { ...props, draft: review, cancel: () => launch(null) });
  if (draft)
    return /* @__PURE__ */ React6.createElement(
      Composer,
      {
        ...props,
        draft,
        cancel: () => {
          set(null);
          if (location.search.includes("new="))
            router3.get(url2("campaigns"));
        }
      }
    );
  return /* @__PURE__ */ React6.createElement(React6.Fragment, null, /* @__PURE__ */ React6.createElement(
    Header,
    {
      title: "Campaigns",
      detail: "Personalize email and ad copy with your prospect research."
    },
    /* @__PURE__ */ React6.createElement(Button4, { onClick: () => set(start("Email")) }, /* @__PURE__ */ React6.createElement(Icon, { name: "plus" }), "New campaign")
  ), !props.records.total && /* @__PURE__ */ React6.createElement("div", { className: "me-grid" }, ["Email", "Ad"].map((channel) => /* @__PURE__ */ React6.createElement("section", { key: channel }, /* @__PURE__ */ React6.createElement("div", { className: "me-heading" }, /* @__PURE__ */ React6.createElement("span", { className: "me-symbol" }, /* @__PURE__ */ React6.createElement(
    Icon,
    {
      name: channel === "Ad" ? "target" : "mail"
    }
  ))), /* @__PURE__ */ React6.createElement("h2", null, channel === "Ad" ? "Ad copy" : "Email campaign"), /* @__PURE__ */ React6.createElement("p", null, channel === "Ad" ? "Write a headline and message, then copy them to your ad platform." : "Personalize a message and review opted-in recipients before sending."), /* @__PURE__ */ React6.createElement(
    Button4,
    {
      variant: "outline",
      onClick: () => set(start(channel))
    },
    channel === "Ad" ? "Write an ad" : "Draft an email",
    /* @__PURE__ */ React6.createElement(Icon, { name: "arrow" })
  )))), props.records.total > 0 && /* @__PURE__ */ React6.createElement("section", null, props.records.data.map((c) => /* @__PURE__ */ React6.createElement("div", { className: "me-row", key: c.id }, /* @__PURE__ */ React6.createElement("div", null, /* @__PURE__ */ React6.createElement("small", null, c.channel, " \xB7", " ", c.launched_at ? "Launched" : "Draft"), /* @__PURE__ */ React6.createElement("h2", null, c.title), /* @__PURE__ */ React6.createElement("small", null, [c.segment, c.objective].filter(Boolean).join(" \xB7 ")), /* @__PURE__ */ React6.createElement("p", null, c.subject), c.launch_request && !c.launched_at && /* @__PURE__ */ React6.createElement(LaunchRequest, { request: c.launch_request }, props.canSend && /* @__PURE__ */ React6.createElement(
    "button",
    {
      className: "me-link",
      onClick: () => router3.post(
        url2(
          "campaigns/" + c.id + "/decline-launch"
        ),
        {},
        {
          preserveScroll: true
        }
      )
    },
    "Decline request"
  )), c.launched_at && /* @__PURE__ */ React6.createElement("details", null, /* @__PURE__ */ React6.createElement("summary", null, "View message"), /* @__PURE__ */ React6.createElement("pre", null, c.body))), /* @__PURE__ */ React6.createElement("div", { className: "me-actions" }, c.launched_at ? props.stats[c.id]?.map((s) => /* @__PURE__ */ React6.createElement("span", { className: "me-tag", key: s.status }, s.total, " ", s.status)) : /* @__PURE__ */ React6.createElement(React6.Fragment, null, /* @__PURE__ */ React6.createElement(
    Button4,
    {
      variant: "outline",
      onClick: () => set(c)
    },
    "Edit"
  ), c.channel === "Email" && /* @__PURE__ */ React6.createElement(Button4, { onClick: () => launch(c) }, "Review & send"))), (c.channel === "Ad" || c.launched_at) && /* @__PURE__ */ React6.createElement(
    Outcomes,
    {
      campaign: c,
      business: props.business
    }
  ))), /* @__PURE__ */ React6.createElement(Pager, { records: props.records })));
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
    performance: Performance
  }[props.page];
  return /* @__PURE__ */ React6.createElement("div", { className: "me" }, /* @__PURE__ */ React6.createElement(Head, { title: titles[props.page] }), /* @__PURE__ */ React6.createElement(
    Page,
    {
      key: props.page,
      ...props,
      ...Page === Editorial || Page === Performance ? { Field, Header, Errors, Pager } : {}
    }
  ));
}
registerPage2("Marketing/Workspace", Workspace);
