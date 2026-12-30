# Connect Google

Search Console, Analytics (GA4) and Google Ads share one connection. There are two ways. Both only read.

| | Sign in with Google | Service account |
| --- | --- | --- |
| Best for | Clients, and anyone who already has access to the data | One company that manages its own server |
| Needs | An OAuth client in Google Cloud | A key file on the server |
| Access | Whatever the signed-in person can see | Only what is shared with the service account's address |
| Ends when | The person withdraws it, or loses access | The key is deleted |

You need the permission **Connect performance data** in the panel. Super Admins have it.

## 1. Prepare a Google Cloud project

Use an account that belongs to the company, not to one employee.

1. Open [Google Cloud Console](https://console.cloud.google.com) and create a project.
2. Enable these APIs under **APIs & Services → Library**:
   - Google Search Console API
   - Google Analytics Data API
   - Google Analytics Admin API
   - Google Ads API
3. For Google Ads, open the **Google Ads API Overview** page of the project and request access. **Explorer** allows 2,880 operations a day, which is enough for one company. Search Console and Analytics work without this step.

## 2a. Sign in with Google

1. Under **Google Auth Platform → Audience**, choose who may sign in:

   | Type | Choose it when | Mind |
   | --- | --- | --- |
   | Internal | Everyone who connects has an account in your Google Workspace, and the project belongs to it | No warning, no verification |
   | External, **In production** | Others connect too, such as clients | Until Google has verified the app, people see an "unverified app" warning and at most 100 can connect |
   | External, Testing | Only for a quick try | The connection stops after 7 days |

2. Under **Clients**, create an OAuth client of type **Web application**. Add this redirect URI, with your own address:

   ```
   https://YOUR-DOMAIN/admin/marketing/google/callback
   ```

   It has to match `APP_URL` exactly, including `https`. The Performance page shows the right one.
3. Put the client ID and secret in `.env`, then run `php artisan config:cache`:

   ```
   GOOGLE_CLIENT_ID=
   GOOGLE_CLIENT_SECRET=
   ```

4. Open **Marketing → Performance**, choose **Connect Google**, sign in, and tick every box Google shows.

## 2b. Service account

1. In the project, create a service account and a JSON key.
2. Give its address (`...@...iam.gserviceaccount.com`) access to the data:
   - **Search Console:** Settings → Users and permissions → add with *Restricted* permission.
   - **Analytics:** Admin → Property access management → add as *Viewer*.
   - **Google Ads:** Admin → Access and security → add with *Read only* access, on the account or on the manager account above it.
3. Copy the key to the server, **outside the web folder**, readable only by the user the app runs as (`chmod 600`).
4. Put its path in `.env`, then run `php artisan config:cache`:

   ```
   GOOGLE_SERVICE_ACCOUNT=/home/USER/google-service-account.json
   ```

5. Open **Marketing → Performance** and choose **Use this server's service account**.

## 3. Choose what to follow

Pick one property of each, or leave one out. Accounts under a Google Ads manager account are listed too: check the number, because names can mislead. The first figures arrive in about a minute, 14 months of history after that. See [Performance](performance.md) for what is stored.

## Permissions asked for

| Scope | For |
| --- | --- |
| `webmasters.readonly` | Search Console |
| `analytics.readonly` | Analytics |
| `adwords` | Google Ads. Google has no read-only version. The app only calls `listAccessibleCustomers` and `search`, which cannot change anything |
| `openid`, `email` | To show which account is connected |

## Problems

| Message | What to do |
| --- | --- |
| Google no longer accepts this connection | Connect again. If it happens every week, the project is still in *Testing* |
| This API is not enabled in the Google Cloud project | Enable it (step 1), wait a few minutes, choose **Sync now** |
| Access to this was not granted | Connect again and tick all boxes |
| The connected account has no access to this | Give the account or service account access in that product |
| The redirect address is not registered | Add the redirect URI shown to the OAuth client |
| Google does not accept the client ID and secret | Check both in `.env` and run `php artisan config:cache` |
| The daily or hourly limit of Google is used up | Nothing. It continues at the next sync |
| This version of the Google Ads API is retired | Set a newer `GOOGLE_ADS_API_VERSION` in `.env`. The default is in `config/services.php` |
