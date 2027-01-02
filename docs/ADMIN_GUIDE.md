# InspireONE — Staff Guide

InspireONE is the Mega Inspire back office at **https://megainspire.com.my/admin**. It manages the public website,
customer inquiries, partner applications and events. Ticketing, payment, QR attendance, affiliates and certificates
stay on **BCL.my**; InspireONE only stores the links to them.

What you see in the sidebar depends on your role. If a menu or button is missing, you don't have that permission:
ask a Super Admin or Administrator. Hiding a button isn't the only safeguard, because the system also refuses the
action itself.

## Signing in

- Sign in with your work email. Use **Forgot password?** on the login page to reset your password.
- After five tries in a minute, sign-in is blocked for a short time. After ten wrong passwords for one account within
  15 minutes, that account can only be opened from an internet connection it was used from in the last 60 days; wait up
  to 15 minutes, or use your usual connection.
- Change your name or password under your avatar (top right), then **Profile**. Passwords need at least 12
  characters, with capital letters, small letters and numbers. This applies to **Forgot password?** too; a password you
  already have keeps working.
- **Two-step login:** Super Admins need a code from their phone as well as their password; other staff can switch it on
  under **Profile**. Set-up: install an authenticator app (Google Authenticator, Microsoft Authenticator …), scan the
  picture or, on the same phone, copy the code into the app, then type the 6 digits it shows. **Save the 8 recovery
  codes** somewhere other than your phone: each one signs you in once if you lose it.
- Lost the phone *and* the recovery codes? Another Super Admin can open **Users & Roles**, edit the account and choose
  **Reset two-step login**. If there is nobody else, see *Locked out* in `docs/DEPLOYMENT_CPANEL.md`.
- You're signed out after 5 minutes without tapping or typing, with a warning in the last minute; anything not yet
  saved is lost. There is no "Remember me". Every sign-in and failed attempt is recorded in the audit log.

## On your phone
- **Bottom bar:** Home, your two main lists, **Add** (new expense, pay a bill, new customer …) and **Menu**. In the menu,
  tap a group to unfold it. You only see what your role may open.
- **Forms** show **Save** at the bottom of the screen instead of the bar.
- **Lists** show one card per record. Inquiries, partners, customers and contact messages have **Call**, **WhatsApp** and
  **Email** buttons when you open them.
- **Keep it on your home screen:** open InspireONE in the phone's browser and choose **Add to Home Screen** (iPhone:
  Share menu; Android: browser menu). It needs an internet connection.

## Dashboard
**Waiting for you** lists work that needs attention; tap a line to open it. **Shortcuts** start the most common tasks.


This shows new inquiries, pending partner applications, upcoming events and recent activity. Each card only
includes records you're allowed to see.

## Customer Management

### Inquiries

Every website inquiry gets a reference such as `MI-LD-2026-00001` and starts as **New**. The tabs filter the list:

| Tab | Shows |
|---|---|
| Open | Everything not yet Confirmed, Lost or Cancelled |
| New | Not yet picked up |
| Unassigned | Open inquiries without an owner (only for staff who assign leads) |
| Assigned to me | Your own work |
| Closed | Confirmed, Lost and Cancelled |

**Workflow:** New, then Assigned, Contacted, Qualified, Consultation, Proposal Preparation, Quotation Sent, and
finally Confirmed, or Lost/Cancelled.

- **Assign** (*Lead Assignment*): choose an owner. They get a notification in InspireONE and by email.
- **Change status:** a reason is required for Lost and Cancelled. Every change is kept in *Status history*.
- **Log activity:** record a note, call, email, meeting or follow-up. Give a follow-up a due date and it appears
  under *Follow-up Records*.
- Event Consultants and Project Coordinators only see inquiries assigned to them.

### Customers, organisations and messages

Customer and organisation records are created from inquiries. You can edit them, but don't delete them while they
still have inquiries. *Contact Messages* holds the general Contact Us form: mark each message Read, Replied or Archived.

## Partner Management

Partner applications arrive as **Pending Review**.

1. **Verify:** open the application, check the business details and the uploaded documents (SSM, profile,
   portfolio). Downloads are recorded in the audit log. Then set the application to **Under Verification**.
2. **Approve** or **Reject** (a reason is required to reject). You can choose whether the applicant is emailed
   about the decision.
3. **Suspend** an approved partner if needed, giving a reason. Suspending or rejecting a partner removes them from the website
   automatically.
4. **List publicly:** only possible when the partner is Approved *and* agreed to be listed. Without that consent,
   their details never appear on the website.

*Partner Categories* controls the service categories offered on the registration form.

## Event Management

- **Events:** create an event in English, and optionally Bahasa Melayu. Each event gets an internal ID
  (`MI-EVT-…`). Set **Registration status** (Coming soon, Open, Closed, Sold out) and **Status** (Draft or
  Published). Only published events appear on the website.
- **BCL links:** under the event, add the BCL.my URLs for registration, ticket, payment, consultation, participant
  access or certificate. Only addresses on `bcl.my` (or a host a Super Admin approved under BCL settings) are
  accepted.
- The *Upcoming Events* and *Past Events* menu items are shortcuts to filtered lists.

## Expenses

Only Super Admins see this section. To let somebody else use it, a Super Admin adds the expense permissions to that
person's role under *Settings → Roles*, then adds the person to a company.

Made for phones: see *On your phone* above for the bottom bar and the home-screen shortcut.

- **Add an expense:** tap **Add** in the bottom bar, then **Add expense**; enter the amount, choose **Personal** or a company, pick a category and take
  a photo of the receipt. *Save & add another* keeps the date and company, for a pile of receipts.
  The categories you use most come first; tap **Show all** for the rest.
- **Paid with:** tap **Add card or wallet** under the choices to add your own, for example *Debit Card - CIMB* or
  *E-Wallet - TnG*. Change, rename or switch them off under *Expenses → Cards & Wallets*. Enter a short name only, never
  the card number. The list is yours alone; on a company's expenses, its managers see the name too. Use the filter button to list
  everything paid with one card.
- **Who sees what:** personal expenses are visible only to you, not even to Super Admins. Company expenses are visible
  to you and that company's managers.
- **I used my own money:** switch this on when you paid for a company yourself. It counts under **To be paid back**
  until a manager opens it and chooses **Mark as paid back**. After that, nobody can edit or delete it unless a manager
  undoes the repayment.
- **Managers:** tap the *To be paid back* total to list everything owed, tick the expenses and mark them together.
- **Totals:** the list starts on *This month*. Use the filter button for other periods and categories. The breakdown
  by category and company is under the list.
- **Download CSV** saves the expenses currently listed, for Excel or your accountant.
- **Bills & Commitments:** add each bill that returns (premises rental, electricity, telephone, loans, insurance) once
  per company, with its usual amount and due day. The list shows every month as *Paid*, *Due* or *Overdue*. Tap **Pay**,
  enter the real amount and add the receipt: it is saved in your expenses, so don't enter it there again. Use the
  month buttons to look back or ahead. Delete the expense to make a month unpaid again. The number in the menu counts
  bills that are overdue or due within three days. When a contract finishes, set its end date.
  - *How often:* choose every month, 3 months, 6 months or year. For road tax, insurance, SSM or domain renewals, enter
    the next due date; the bill then shows only in the months it is due. **Coming up**, under the list, shows the next
    date of every bill that isn't monthly.
  - *Reminders:* InspireONE emails you 3 days before a bill is due, on the day, the day after, and then every Monday
    until you mark it as paid. It is one email a day at most, sent around 8 am, with the same alert under the bell. Tap
    **Reminders** above the list to choose 7, 3 or 1 days before, or to switch them off. Each person sets their own. Bills
    that come every 6 months or every year also get a reminder 30 days before.
  - *Instalments (SPayLater, loans):* enter the amount per month and the **number of payments**. The list shows
    "Payment 2 of 6" and stops after the last one. Don't also enter the full purchase price as an expense, or it counts
    twice. If it is your own SPayLater account, switch on **I pay this with my own money**: the company then owes you
    each payment.
  - *Shared by two companies:* choose **Share with another company**, then **Half each** (pay once, enter the full
    amount, and half is saved for each company) or **Take turns** (the first company pays the first month, the other
    the next). Each company's tab shows only its own share.
- **Companies:** add a company and choose its managers and
  members. Setting up a company doesn't show you its expenses unless you are one of its managers. A company that has
  expenses can't be deleted; switch off *Active* to archive it.

## Website Management

- **Pages:** About Us, Event Consultancy, Privacy Policy and Terms & Conditions keep fixed web addresses. Other
  pages publish at `/pages/<slug>`.
- **Homepage sections:** edit headings and text. The section items (cards, steps, buttons) are structured data,
  and the editor checks the format before saving.
- **Banners, Services, Business Divisions, Portfolio, Media posts:** upload images as JPG/PNG/WebP. Smaller WebP
  versions are created automatically for faster pages.
- **Media posts** appear in the public Media Centre (`/media-centre`, linked from the footer) once Published; a
  future publish date schedules them. Videos are shown as a "Watch the video" link (https only), not embedded,
  because the website allows no third-party players. The type (News, Announcement, Article, Video, Gallery)
  drives the filter chips.
- **Testimonials** can only be published after the client's consent is recorded.
- **Translations:** every content record has a *Bahasa Melayu* section. An empty field shows the English text on
  the BM page.
- Don't publish anything you can't substantiate: projects, client names or logos, testimonials, awards or
  credentials. Portfolio entries need a real, completed project.

## Settings (Administrators and Super Admins)

| Page | Purpose |
|---|---|
| Company Profile, Contact, Social Media | Details shown on the website footer, Contact page and structured data |
| Branding | Logos (PNG/WebP only), favicon and social sharing image |
| Email Notifications | The team mailbox that receives new inquiries and partner applications |
| BCL Configuration | Default BCL.my links and any extra approved hosts |
| Users & Roles | Create staff accounts, assign a role, deactivate leavers (don't delete them: deactivating keeps their history) |
| Roles | Super Admin only: adjust which permissions each role has (changes are audited) |
| Audit Logs | Who did what and when: data changes, sign-ins, document downloads |

Rules that apply to everyone, Super Admins included:

- Nobody can change their own role, deactivate themselves or delete themselves.
- Administrators can't create or edit Super Admins.
- Never paste passwords, API keys or bank details into settings or content fields.

## Personal data (PDPA)

- Inquiry and partner data is confidential: use it only to serve the client or partner.
- Partner documents are stored privately and can only be downloaded through InspireONE.
- Don't export or forward personal data outside the company without a business need.
- Requests from people to access or correct their data go to the Super Admin.
