<h1 align="center"><img src="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/badges.svg" alt="" width="112" height="112"><br>Badges for Forumwright</h1>

<p align="center"><strong>Small thank-yous for the things people do in your community.</strong><br>Some are earned, some you give, with a few words on why.</p>

<p align="center"><a href="https://forumwright.com">Forumwright</a> · <a href="https://community.forumwright.com">Our community</a> · <a href="CHANGELOG.md">What changed</a> · <a href="https://community.forumwright.com/t/support">Help</a></p>

<p align="center"><picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/all-dark.webp"><img src="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/all.webp" alt="The page with all badges: how many you have, which ones you're close to, and every badge with the number of people who have it" width="860"></picture></p>

## What you get

- **Twelve drawn badges to start with**, and as many of your own as you like.
- **Eight rules** that give a badge by itself: posts, replies, discussions started, best answers, reactions, years as a member, courses finished, and the size of a group somebody runs.
- **Bronze, silver and gold**, so there's always a next one.
- **A badge for finishing a course**, made by whoever teaches it.
- **A badge beside each name**, in discussions and lists of people, a shelf on every profile, and a link in the menu.
- **Badges you give by hand**, for what no rule can see.
- **Word of it in the bell and by email**, with the badge as a picture. Members choose what they get.
- **A page for every badge**, with the people who have it, and a Badges tab on profiles.
- **Each member decides** which of their badges show, and which one stands beside their name. How far they are is only for them.
- **A history for your team:** who earned, gave or took back what, and why.
- **A badge that comes with something people buy**, with the purchase's own number on it. It goes when the money goes back. For communities with Pro.

<p align="center"><picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/one-dark.webp"><img src="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/one.webp" alt="One badge, Problem solver: its three levels, how far you are, and the people who have it" width="860"></picture></p>

## Beside every name

The badge somebody is proudest of stands beside their name. Point at it, and a small card says what it is. On a phone, a tap opens it.

<p align="center"><picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/names-dark.webp"><img src="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/names.webp" alt="A discussion: a small badge beside each name, and the card that opens when you point at one" width="860"></picture></p>

## Make your own

Pick a shape, a color and a picture, or bring a picture of yours. The preview is the real badge, and while you type a number you see how many members would have it today.

<p align="center"><picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/make-dark.webp"><img src="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/make.webp" alt="Making a badge in the admin: name, shape, color and picture, with a preview in bronze, silver and gold" width="860"></picture></p>

## A badge for finishing a course

Whoever teaches a course can make a badge for it, right in the course's editor. Whoever finishes the course gets it on the spot. Until then it's on the course's page and fills up with every lesson.

<p align="center"><picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/course-dark.webp"><img src="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/course.webp" alt="Finishing a course: the badge First loaf on an open book, with the members who have it too" width="860"></picture></p>

A course's badge always stands on a book, so nobody takes it for one of yours. You decide which roles may make one. You see all of them in one place, and you can turn one off or take it away.

<p align="center"><picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/course-make-dark.webp"><img src="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/course-make.webp" alt="Making a badge in a course's editor: name, sentence, shape, color and picture, with a preview beside it" width="860"></picture></p>

## On the phone, in the dark

When somebody earns a badge, a small card says so on the next page they open. It leaves by itself after a few seconds, and members can turn it off.

<p align="center"><img src="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/phones.webp" alt="Three phones in dark mode: all badges, the card that says you earned one, and one member's badges" width="860"></p>

## In the bell and by email

An email says which badge it is and what it was for. If somebody gave it, it says who, and shows their words. What people did before you turned Badges on is one quiet line in their bell, never an email. The same goes for what comes over from another forum later.

<p align="center"><picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/told-dark.webp"><img src="https://raw.githubusercontent.com/forumwright/badges/main/.github/pictures/told.webp" alt="The bell with news about four badges, and an email about a badge somebody gave, with their words" width="860"></picture></p>

## Install

Badges needs Forumwright 0.1.1 or newer. An older Forumwright gets Badges 1.1.0.

In your site, open **Admin → Extensions → Browse**, look for **Badges** and install it. Or on the command line, in Forumwright's folder:

```bash
composer require forumwright/badges
```

Then turn it on under **Admin → Extensions** and open its settings there. Take the badges you like, and decide whether what people did before today counts. Everybody gets what they've earned over the next minutes. Whoever was here last comes first.

**Updating.** Press **Update** under **Admin → Extensions → Updates**, and you're done. Updated with Composer instead? Then turn Badges off and on once under **Admin → Extensions**: that brings its tables up to date, and nobody loses anything.

Badges needs Forumwright's scheduled task, the cron job from the installation. Without it, badges can only be given by hand.

Members find all badges at `/badges`, or in the menu.

## Who may do what

Under **Admin → Roles and permissions**:

- **Give badges:** by hand, with a few words on why. Also taking one back.
- **Make and change badges:** everything on the Badges page in the admin.
- **Make a badge for their own courses:** one for each course they're an instructor of. Until you allow it for a role, only owners can, and whoever may make and change all badges.

## What it keeps about members

Who has which badge, since when, at which level, who gave it and why. How many posts, replies, best answers and so on somebody has. What they chose to show, and who made a course's badge.

Members find it in their own download, in the folder `badges`. When an account is erased, its badges and numbers go. Badges that account gave to others stay, without its name, and if its name is in the words, the words go too.

Nothing is sent to other sites, and nothing is loaded from them.

## Its files

Your server draws each badge once and saves it as small files in `storage/app/public/forumwright-badges`. Pictures that you or an instructor upload are there too. When a badge gets a new look, the pictures for its older emails stay, so those emails keep theirs. They go when you delete the badge. If you remove Badges with its data, the tables go and this folder stays: you can delete it.

## Light on your server

Nothing is counted while somebody opens a page or writes a post. The scheduled task looks once a minute for members who did something, and goes through everyone once a day. It can be stopped at any moment and goes on where it was. A page with twenty members asks the database as often as a page with one.

Tested on MariaDB, MySQL and PostgreSQL, with 200,000 replies.

## Bugs and ideas

Tell us in our community: [bugs](https://community.forumwright.com/t/bugs), [ideas](https://community.forumwright.com/t/feature-requests), [help](https://community.forumwright.com/t/support).

## License

[MIT](LICENSE.md). The drawings are part of it.
