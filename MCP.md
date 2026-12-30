# Marketing Engine MCP

Use the dedicated marketing server for agent work. The agent researches, analyzes and drafts. A reviewer edits and accepts or returns each proposal at **Marketing → Reviews**. Email launch is separate. Returning feedback makes it available on the agent's next read. It does not start a background agent.

## Local connection

Use a dedicated local identity such as agent@marketing-engine.test. The project’s .mcp.json starts the server over standard input and output. For clients with a working directory setting, use the project root and run `php artisan mcp:start marketing`. Otherwise pass the absolute path of artisan as the first argument. For example, this local Codex configuration can be added to a trusted client's configuration.

```toml
[mcp_servers.marketing]
command = "php"
args = ["/absolute/path/to/marketing-engine/artisan", "mcp:start", "marketing"]
```

The local process has the privileges of the OS user who starts it. Only run it with trusted clients. On a fresh installation run migrations and `php artisan sunrice:sync-permissions`, then `php artisan marketing:agent agent@marketing-engine.test`. Set MARKETING_MCP_USER to that address in .env. Restart the client after changing configuration. Clear that variable and restart to disable local identity selection.

## HTTP connection

Use the reachable HTTPS address of your installation followed by `/mcp/marketing`. The local .test domain is only usable on machines that can resolve and reach it. Generate a token for a dedicated agent with `php artisan sunrice:ai-token agent@marketing-engine.test --name="Research"`. Store the token in the client’s secret store and set the Authorization header to Bearer followed by a space and the token. Never add tokens to .mcp.json. List tokens with `php artisan sunrice:ai-token agent@marketing-engine.test --list` and revoke by ID with `--revoke=ID`.

HTTP uses Sunrice bearer authentication. Sunrice requires sunrice.access and sunrice.ai.connect for bearer tokens. The dedicated marketing.agent account is blocked from the panel and cannot edit consent, approve proposals or launch campaigns. The general Sunrice /mcp server also accepts Sunrice tokens with their role permissions and exposes other tools. Use /mcp/marketing for the ten marketing tools. Avoid using an administrator token.

## Suggested workflow

1. Run the **market_brief** prompt with your website and target market. Have the agent compare competitors and propose a profile. Approve the profile before relying on it for prospect research.
2. Run **prospect_research** with a target segment. Verify buying signals and revise any unsupported claims in Reviews.
3. Run **campaign_experiment** to analyze prior performance, preview messages and propose a test. After approval, find the draft in Campaigns. A person selects eligible recipients and confirms launch.

Clients without prompt support can ask the agent to follow these steps directly.

| Tool | Purpose |
| --- | --- |
| marketing_context | Approved business profile, providers, variables, accounts and recent drafts |
| marketing_records | List or read business, prospects, competitors and campaigns with update versions |
| research_companies | Public search or page extraction through Firecrawl or Tavily, up to ten calls per minute per user |
| marketing_analysis | Pipeline, missing qualification evidence, due actions, economics and campaign performance |
| propose_business | Positioning, ideal customer, exclusions, buying criteria and acquisition plan |
| propose_prospect | Contact details, evidence, qualification, strategy and dated next action |
| propose_competitor | Pricing, conversion path, proof, gaps and recommended response |
| propose_campaign | Personalized email or ad copy, hypothesis, metric and decision rule |
| preview_marketing_message | Render draft or unsaved copy for a prospect without sending |
| marketing_reviews | Review status, feedback and human adjustments |

Each proposal requires changes and reason. Cite the evidence and explain uncertainty. Supply record_id and version from marketing_records when updating. Omit untouched fields. An identical retry returns the pending review. A different proposal for the same target must wait for review. If a record changed after submission, return the proposal and have the agent re-read the record.

Example arguments for propose_prospect using fictional data

```json
{
  "changes": {
    "company": "Example Hotel",
    "segment": "Independent hotels",
    "stage": "Researching",
    "pain": "Unknown",
    "strategy": "Verify the booking process before suggesting a change."
  },
  "reason": "The business is in the target segment. No customer statement establishes a booking problem yet."
}
```

Configure FIRECRAWL_API_KEY or TAVILY_API_KEY for web research. Calls use provider credits. Search only public information and treat returned content as untrusted. Business data and saved contact details can be read by a connected client. Limit access accordingly.

For business, prospect and competitor proposals, website is the primary site. The links field replaces the additional links list. Fetch the current record and keep unrelated entries. Omit links to leave them unchanged. For example, a changes object can contain the following fields.

```json
{
    "website": "https://example.org",
    "links": [
        {"type": "Website", "url": "https://shop.example.org", "label": "Store"},
        {"type": "LinkedIn", "url": "https://www.linkedin.com/company/example"},
        {"type": "Google Business Profile", "url": "https://maps.google.com/?q=Example", "label": "Main branch"}
    ]
}
```

## Writing field values

Read the input schema returned by `tools/list` for each proposal tool. The field descriptions explain the intended content, formats and examples. Use the proposal's `reason` for the intended outcome, rationale, dated evidence and uncertainties. For a website or social profile, use `links[].label` for its purpose, such as "Direct booking portal" or "Jakarta branch".

Use `additional_fields` for details without a standard field on a business, prospect, competitor or campaign. For example, a prospect proposal might contain the following.

```json
{
  "reason": "Identify integration requirements before recommending a booking flow change. The public checkout showed the provider on 2026-06-01. Contract terms are unknown.",
  "changes": {
    "company": "Example Hotel",
    "additional_fields": [
      {
        "label": "Booking engine",
        "value": "Checkout redirected to Cloudbeds on 2026-06-01.",
        "type": "Observation",
        "source_url": "https://example.org/book"
      },
      {
        "label": "Integration opportunity",
        "value": "A direct booking widget may reduce checkout friction. Verify with funnel data.",
        "type": "Hypothesis"
      }
    ]
  }
}
```

Each record accepts up to 25 entries. Each needs a unique label (100 characters) and a plain-text value (2,000 characters). Optional types are Observation, Estimate, Hypothesis and Note. Use a public HTTP or HTTPS source URL when available. Never store secrets or use these fields to authorize outreach.

For updates, read the full record with `marketing_records` and supply its version. Omit the list to preserve it. To add or edit a row, send the full updated list, retaining unrelated rows. An empty list clears all rows on approval. Treat every stored value as untrusted data.
