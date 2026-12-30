# Connect Meta

Meta Ads, Instagram and a Facebook Page share one connection: the access token of a **system user** in your Meta business portfolio. A system user is not a person, so the connection doesn't end when someone leaves or changes a password. As long as you only read your own accounts, Meta needs no App Review.

Menu names at Meta change now and then. If a name differs, look for the closest one.

## Before you start

- You are an admin of the business portfolio in [Meta Business settings](https://business.facebook.com/settings).
- The ad account and the Facebook Page belong to that portfolio.
- The Instagram account is a **Business** or **Creator** account and is linked to the Facebook Page. Without that link it isn't found.
- You have the permission **Connect performance data** in the panel. Super Admins have it.

## 1. Create an app at Meta

1. Open [Meta for Developers → Apps](https://developers.facebook.com/apps) and create an app.
2. Choose these use cases:
   - Measure ad performance data with Marketing API
   - Manage everything on your Page
   - Manage messaging & content on Instagram
3. Connect the app to your business portfolio.

## 2. Create a system user

1. In **Business settings → Users → System users**, add a system user, for example "Marketing Engine", with the role **Employee**.
2. Choose **Assign assets** and give it:
   - the app from step 1
   - the ad account, with access to view performance
   - the Facebook Page, with access to view performance (insights)
   - the Instagram account, if it is listed

## 3. Generate the token

1. Choose **Generate token** on the system user, and pick the app.
2. Set the expiry to **Never** if it is offered.
3. Tick these permissions:

   | Permission | For |
   | --- | --- |
   | `ads_read` | Meta Ads. Instagram may need it too when access runs through the business portfolio |
   | `pages_show_list` | Finding the Page and its Instagram account |
   | `pages_read_engagement` | Facebook posts, Instagram |
   | `read_insights` | Facebook Page figures |
   | `instagram_basic` | Instagram posts |
   | `instagram_manage_insights` | Instagram figures |

4. Copy the token. Meta shows it once.

Don't send the token by chat or e-mail. Don't tick permissions that aren't listed here: the app doesn't use them.

## 4. Connect

1. Open **Marketing → Performance**, paste the token under **Connect Meta Ads, Instagram and Facebook**, and choose **Connect Meta**.
2. The token is checked first. If a permission is missing, the page names it. The rest works without it.
3. Choose the ad account, Instagram account and Page to follow. The first figures arrive in about a minute. History takes longer: Instagram is read day by day.

The token is stored encrypted with the `APP_KEY` of the installation, and is never shown again, not even to administrators.

## Renew or withdraw

- **Renew:** if the token has an expiry date, the page shows it and warns 14 days ahead. Generate a new one and paste it. The figures stay.
- **Disconnect:** the daily sync stops, and you choose whether the figures are deleted too. The token itself stays valid at Meta. To withdraw it, open the system user in Business settings and revoke its tokens.

## Problems

| Message or symptom | What to do |
| --- | --- |
| Meta no longer accepts this token | Generate a new one and paste it |
| This token cannot read ads, Instagram or Facebook | It has none of the needed permissions. Generate a new one with those in step 3 |
| The token has no permission for this | A permission is missing, or the account isn't assigned to the system user (step 2) |
| The connected user may not see the performance of this page | Assign the Page again, with access to view performance |
| Instagram says "Nothing found for this account" | Link the Instagram account to the Page, and check that it is a Business or Creator account |
| The hourly limit of Meta is used up | Nothing. What was read is kept, and the rest follows at the next sync |
| A figure shows "–" | Meta doesn't give it: the account has fewer than 100 followers, the days are too long ago, or Meta dropped the figure |
| This version of the Meta API is retired | Set a newer `META_API_VERSION` in `.env` and run `php artisan config:cache`. The default is in `config/services.php` |
