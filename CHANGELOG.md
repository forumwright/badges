# Changelog

## 1.4.0

**Updated with Composer?** Turn Badges off and on once under Admin → Extensions. That brings its tables up to date, and nobody loses anything. Until then everything you had keeps working, and Admin → Badges reminds you. Updated under Admin → Extensions? Then there's nothing to do.

New:

- **A badge can come with something people buy.** With Pro, a product under Payments has “A badge” under “What they get”. People get it the moment they've paid, a guest with their account. It goes when all of the money goes back, and rests while a bank looks into a dispute. Pick one of the badges you give yourselves.
- **Everyone's own number.** Such a badge can show the number of the purchase on a plate: on its page, on profiles, on the small card and in the bell. Its page shows everyone who has it, in the order of their numbers. The switch is in Admin → Badges, where you make the badge. The number needs Forumwright 0.1.2.
- **Another sentence for others.** A badge can speak to whoever has it (“You believed in this one.”) and say something else to everybody who doesn't. Leave it empty, and everybody reads the same.
- **An oak wreath and an acorn** to draw with. The wreath is always in gold, or in the metal of its level, and only for your own badges, never for a course's.

Fixed:

- After an import from another forum, everybody got a notification and an email for each badge their old posts and years had earned. They still get the badges, and now it's one line in the bell and no email, like what people did before you turned Badges on. The same goes for discussions a command writes with an older date.
- Under Badge history and Course badges, the links to more pages were a large arrow across the screen as soon as there were more than one page.

## 1.3.0

This version needs Forumwright 0.1.1 or newer. On an older one you keep Badges 1.1.0. There's no 1.2.0: what was planned for it is in here.

New:

- **A badge for finishing a course.** Whoever teaches the course makes it, in a new Badge tab of the course's editor. Whoever finishes gets it on the spot, on a page of its own or, with Pro, beside their certificate. Until then it's on the course's page and fills up with every lesson. People who finished before can have it too, quietly.
- **You keep the last word on those.** Allow it for a role under Admin → Roles and permissions: “Make a badge for their own courses”. Until then only owners can, and whoever may make and change all badges. Admin → Badges → Course badges shows all of them, and you can turn one off or take it away with a word on why. They always stand on a book, and names of roles or of your own badges are refused.
- **A new badge is in the bell, and in an email with its picture.** An email about one somebody gave says who it's from, and shows their words. Members have a row for it under Settings → Notifications. What they did before you turned Badges on is one line in the bell, never an email.

Changed:

- **Giving a badge by hand is easier.** The list of members opens as soon as you're in the field, and gets shorter while you type a handle, a first name or a last name. When somebody can't get a badge, it says why. And whoever may make and change badges can give themselves one, too.
- **Badges, Badge history and Badge settings are three pages now**, each with its numbers on top. Your old links and bookmarks still lead there.

Fixed:

- In Chrome on Android, badges could make parts of a page show in the wrong place, some with bright pink patches. They're drawn in another way now and look the same.
- On a site for trying things out (`APP_ENV` isn't `production`), the card about a badge somebody gave you stayed away.
- When an update draws badges in a new way, they change by themselves within minutes. Until now somebody had to open Admin → Badges first.
- Your own handle in “Give a badge” found nobody and didn't say why, and a whole handle nobody had picked from the list counted as nothing.
- On SQLite, giving a badge or taking one back could fail with an error while somebody else did the same.
- A very large photo for a badge could end in an error page on a server with little memory. Now you read that it's too large.
- A photo taken with a phone could lie on its side in a badge. Pick the picture again in Admin → Badges to turn it upright.

## 1.1.0

New, on Forumwright 0.1.0-alpha.339 and newer:

- **A badge beside each name**, in discussions, replies and lists of people. Point at it and a small card says what it is; a tap opens the badge. Members pick which one it is. Until they do, it's their newest, and for what they earned all at once the highest.
- **Up to three beside a name**, if you want: Admin → Badges → Settings.
- **A shelf on profiles**, right under the head.
- **A link in the main menu.** There's a switch for it in the settings.

On an older Forumwright everything stays as it was. The new things show up by themselves once you update it.

## 1.0.0

The first version.

- Twelve drawn badges to start with, and your own: a shape, a color and a picture, or a picture you bring.
- Eight rules that give badges by themselves, most with bronze, silver and gold. Or give one by hand, with a few words on why.
- A page with every badge and the people who have it. Members see how far they are, and only they do.
- A Badges tab on profiles. Each member decides which badges show there.
- A short moment on the page when somebody earns one. Members can turn it off.
- A history for the team: who earned, gave or took back what, and why.
- What people did before you turned it on counts too, if you want it to.
