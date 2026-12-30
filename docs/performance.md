# Performance

**Marketing → Performance** keeps daily figures of search, website, ads and social media in the app's own database. People choose a period and compare it with the one before or with last year. Agents read the same figures through the `marketing_performance` tool and can ask for any period.

To connect: [Google](connect-google.md), [Meta](connect-meta.md).

## Using the page

| Control | What it does |
| --- | --- |
| Period | The last 7, 28 or 90 days, 12 months, this month, last month, or dates you choose. "Last … days" counts back from the last day a source has figures for |
| Compare with | The period before, last year, or nothing. *This month* is compared with the same days of last month, whole months with whole months. *Last year* is 364 days earlier, so weekdays match |
| Lists show | The highest first, or what rose or dropped most |
| A figure | Choose one to see it in the chart. The dashed line is the compared period. Point at the chart to read a day |
| Follow one event | How often one Analytics event happened, over time, by source and by landing page |

The view is in the address, so you can bookmark or share it. If the compared period isn't fully covered, there is no comparison, and the page says so. Periods longer than three months are drawn by full week.

## When figures are read

- Every day at 22:00 UTC, which is 05:00 in Jakarta. **Sync now** does the same at once.
- The first time, the last 28 days come first, then history back to 14 months, so that a month can be compared with last year.
- Recent days are read again every time, because the figures are still corrected.

| Source | Read again each day | Last complete day |
| --- | --- | --- |
| Search Console | 10 days | 2 to 3 days ago |
| Google Analytics | 10 days | Yesterday |
| Google Ads | 35 days, because conversions arrive late | Yesterday |
| Meta Ads | 35 days, because results arrive late | Yesterday |
| Instagram | 5 days | Yesterday in California |
| Facebook Page | 10 days | Yesterday in California |
| Instagram and Facebook posts | Posts of the last 60 days | |

If a sync fails, the page says why, the old figures stay, and the next sync fills the gap.

## What the figures mean

**A click, chat, lead or view is not a customer.** None of these sources knows which contact became a deal.

### Search Console

| Figure | Meaning |
| --- | --- |
| Clicks, impressions | Clicks on, and appearances in, unpaid Google results |
| Click rate | Clicks per 100 impressions |
| Average position | Weighted by impressions. Lower is better |

Lists: search queries and pages. Google leaves out rare queries, so they add up to less than the total.

### Google Analytics

| Figure | Meaning |
| --- | --- |
| Sessions | Visits |
| Engaged sessions | Share of visits longer than 10 seconds, with a key event, or with two or more pages |
| Key events | What the property marks as important, such as a click on the chat button |

Lists: source / medium, channel, landing page, device, city, event.

**Events.** Every event Analytics records is kept, not only the key events. For each one you also see the source / medium and the landing page of the visits it happened in. Events that come with every visit, such as `page_view`, have no such breakdown. The number is how often it happened, not how many people did it. One action can fire several events, so don't add different events up.

To let an agent judge results by an event, tell it which one: "Measure by `JoinChat`" or "compare sent forms by source". For a lasting rule, write it under **Business → Your taste & preferences**.

### Google Ads

| Figure | Meaning |
| --- | --- |
| Cost | In the currency of the account |
| Conversions | What the account counts as one, on the day of the click. The last two weeks are still incomplete |
| Cost per click, cost per conversion | Cost divided by the figure |

Lists: campaign, search term, keyword, conversion action. Rare search terms and most of Performance Max are left out by Google.

### Meta Ads

| Figure | Meaning |
| --- | --- |
| Link clicks | Clicks on links in the ad, not likes or profile visits |
| Results | The same as **Results** in Ads Manager: what the campaign aims for. For one campaign that is a chat, for another a lead or a link click. **Only compare campaigns with the same goal** |
| Cost per result | Cost divided by results |

Lists: campaign, ad, type of result, every action. Actions overlap: one lead can be counted under several names, so never add them up.

### Instagram

| Figure | Meaning |
| --- | --- |
| Views | How often content was played or shown, including paid views |
| Interactions | Likes, comments, saves, shares and replies |
| Profile visits, website clicks | Visits to the profile, taps on the website link |
| Reach per day | Average number of accounts reached in a day. Days can't be added up, because the same people come back |
| Followers | On the last day of the period. Available from 7 July 2026, and only from 100 followers |

### Facebook Page

Views, interactions, page visits, reach per day and followers, as for Instagram. Views include ads.

### Posts

Each post has its figures **so far**, not per day. An older post had more time to collect them, so compare posts of a similar age. Stories are not included: Meta keeps their figures for 24 hours only.

## What agents get

`marketing_context` includes the last 28 days of each source. `marketing_performance` answers questions such as:

| Question | Arguments |
| --- | --- |
| What is connected, and how are we doing? | none |
| Which campaigns lost results in November? | `{"source": "meta_ads", "report": "campaign", "from": "2026-11-01", "to": "2026-11-30", "metric": "conversions", "order": "falling"}` |
| Which searches bring more visitors than last year? | `{"source": "search_console", "report": "query", "compare": "last_year", "order": "rising"}` |
| Which posts got the most saves? | `{"source": "instagram", "report": "post", "metric": "saves"}` |
| Which events are recorded? | `{"source": "analytics", "report": "event"}` |
| What brings chats? | `{"source": "analytics", "report": "event_source", "event": "JoinChat"}` |
| How did chats develop? | `{"source": "analytics", "report": "event", "label": "JoinChat", "trend": "week"}` |
| How did sessions develop? | `{"source": "analytics", "from": "2026-01-01", "to": "2026-12-28", "trend": "month"}` |

The tool says when a period isn't fully covered, instead of showing missing days as zero. Agents can't connect, disconnect or start a sync, and can't change anything at Google or Meta.

## Where it is stored

| Table | Holds |
| --- | --- |
| `performance_connections` | One row per provider. The refresh token or access token is encrypted with `APP_KEY` |
| `performance_sources` | What is followed, which days are covered, the last problem |
| `performance_daily` | Figures per day and report. Up to 500 rows per day and list |
| `performance_posts` | Posts with their figures so far |

A source that is no longer followed keeps its figures. **Disconnect** with *Also delete the figures* removes them.

## Not available yet

- **YouTube:** needs a sign-in by the owner of the channel. A service account can't read it.
- **LinkedIn:** needs LinkedIn's approval for its Community Management API.
- **TikTok:** not planned.
