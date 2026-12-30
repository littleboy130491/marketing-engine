# Marketing Engine

This application uses one shared business profile and company database per installation. Standalone Sunrice Admin provides authentication, roles and AI tokens. The application provides the marketing MCP server. Open the application root to go directly to Marketing → Overview.

## First sign-in

On a new checkout, install Composer dependencies, copy .env.example to .env, set APP_URL, run `php artisan key:generate` and configure the database. On an existing installation, keep the current key and database.

Run `php artisan sunrice:install` interactively to publish the admin assets, apply migrations, sync permissions and choose the first administrator's credentials. Use your own email and a unique password. The installer grants Super Admin to the email you enter, including an existing user with that address. For upgrades without user creation use `php artisan sunrice:install --no-user`.

The marketing bundle is included. After editing resources/js/marketing.jsx, run `npm install` and `npm run build:marketing`. Edit public/marketing.css directly. Run `php artisan test` against the isolated in-memory test database.

## First campaign

1. Complete **Business** with your offer, ideal customers and proof.
2. Use **Discover** with a Firecrawl API key or add companies manually. Search and Read page use Firecrawl credits. Check the source, correct company names, and separate observations from assumptions in research notes. Imported text is untrusted.
3. Record competitor offers and gaps. For prospects, capture the current situation, problem, goal and contact strategy. Move a prospect to Qualified when the offer fits a real need. Stages are manual so a mail submission never implies a conversation or a win.
4. Under **Campaigns**, create an email or ad. Use the starter template or insert fields such as `{company}`, `{need}` and `{offer}`. Preview using an actual prospect. Ad copy can be copied into your preferred ad platform.
5. For email, record explicit consent with the source and date. An address collected from a website does not qualify. Review and select up to 500 eligible recipients per campaign. Launching freezes the draft and creates individual queue items. Changes to reviewed data require another review.

## Connections

- Set `FIRECRAWL_API_KEY` in .env to enable web search and page extraction.
- For staff, grant Sunrice admin access and `marketing.manage`. Only grant `marketing.send` to campaign operators. For AI access see [Agent setup](MCP.md). Use the dedicated marketing server and a separate agent account.
- For Mailgun SMTP configure `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME`. Use a verified sender and the public HTTPS APP_URL so recipients can unsubscribe. Review [Mailgun's acceptable use policy](https://www.mailgun.com/legal/aup/). Leave `MARKETING_LIVE_SEND=false` until ready.
- Use the database queue with `php artisan queue:work --tries=1` under a process manager. After configuration changes, refresh cached configuration and restart workers. Test with your own opted-in address first. Monitor `php artisan queue:failed`. A timeout may occur after SMTP acceptance, so reconcile failures with provider logs before any resend. Jobs claim each delivery once. Unsubscribes suppress the address across all campaigns.
- Accepted counts SMTP submissions. Delivery, bounces and opens require a separate provider event integration. No tracking pixels are added.

## Strategy workflow

1. Pick a segment and write down what makes a customer a good fit, disqualifiers, buying triggers and the offer that reduces risk for the buyer. Use **Monthly acquisition plan** to check capacity. Required sales are the sales target divided by average deal size, rounded up. Required qualified leads are required sales divided by the close rate, rounded up. Spend per lead and customer use the same monthly cost basis.
2. In **Discover**, edit suggested searches before submitting. Public search terms are sent to the selected provider. Verify observations and label assumptions in the evidence notes. Compare competitor promises, pricing, acquisition channels and conversion paths before proposing a counteroffer.
3. Document customer fit, confirmed problems, decision access, budget and timing. Recommendations are rules, not conversion probabilities. They never change the stage automatically. Set a dated next action to surface it in Overview. Mismatch, No need and Unavailable funding exclude a prospect from sends even at the Qualified stage.
4. Enter a consistent segment label on prospects and campaigns. Launch matches the exact label. Leaving it blank permits selection across eligible segments. Define a hypothesis, the change to test, success metric and decision rule before drafting. Use the campaign fields with {cta} and {destination} and the business profile with {entry_offer} and {promise}.
5. Update cumulative results manually for launched email or external ads. Record spend on the same basis and in the same currency as the plan. Compare costs and check the decision rule before scaling. Results replace the previous snapshot. Attribution and split testing are manual.

## Performance

**Marketing → Performance** shows what Google and Meta measured and gives agents the same figures. Connecting needs the permission **Connect performance data**. See [what the figures mean](docs/performance.md), [Connect Google](docs/connect-google.md) and [Connect Meta](docs/connect-meta.md).

## Websites and profiles

Use **Primary website** for the main company site. **Websites & profiles** accepts up to 50 additional links per business, prospect or competitor. You can add several profiles on the same platform. Label branches, regional sites or brands to distinguish them. Use full HTTP or HTTPS URLs.

## Additional fields

Use **+ Add field** in a business profile, prospect, competitor or campaign draft to record details such as a booking platform, seasonal pattern or research hypothesis. Give each field a unique name and a value. Select the evidence type and add a source URL when available. Reviewers can edit or remove proposed rows before approval. These fields provide context only and do not change consent or audience eligibility.

## Insights and Content Ideas

Open **Marketing → Insights** to capture a finding, explain why it matters and assess the evidence. Add source URLs, working documents and supplementary fields. Use **Create idea** on an insight to start a linked brief with the same topic and segment. **Related ideas** filters the library to that insight.

In **Marketing → Content Ideas**, use **New content idea** for a standalone brief or select an existing insight. Capture the angle, audience, objective, channel, format, outline, call to action and target date. Search the library or filter by status and source insight. Use **View & edit** to update records or archive old work. Dates are for planning only.

Each insight says how long it holds: **Evergreen**, **Periodical** (with the period its data covers) or **Situational** (with the condition it depends on). When the check date passes, it is marked **Due for a check**. Agents still see it, marked as unconfirmed. Choose **Still true**, edit it, or add a newer insight that replaces it. Replaced and archived insights stay under **History** and agents no longer use them, except to compare periods.

**Rejecting teaches.** Agents can't propose rejected work again, and they see your reasons, your feedback and the edits you make before approving. A short reason helps most. Write lasting rules under **Business → Your taste & preferences**. Agents may suggest additions there, which you approve like any other proposal.

Agent submissions go to Reviews. Check source access and evidence before approving. An approved insight can support multiple ideas. An approved idea remains a brief. Publishing and campaign delivery are separate decisions. See [the agent guide](MCP.md#from-evidence-to-content) for examples and tool usage.
