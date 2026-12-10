# TravelGenie — Your Journey. Our Intelligence.

**TravelGenie** is a full-stack, AI-powered smart travel planning platform built with **HTML5, CSS3, Bootstrap 5, JavaScript, Core PHP (PDO), and MySQL**.

---

## 1. Architecture & Core Modules

- **Frontend Design System**: Deep Midnight Navy (`#101B2D`), Ocean Blue (`#1769AA`), Travel Teal (`#16A6A1`), Warm White (`#F8FAFC`), Soft Grey (`#E8EDF3`), and Gold Accent (`#E5B85C`), paired with `Poppins` headings and `Inter` body typography, AOS scroll reveals, selective GSAP hero motion, Swiper.js destination carousel, Chart.js budget analytics, and Leaflet/OpenStreetMap route visualization.
- **Backend & Security**:
  - Core PHP with `PDO` prepared statements (`ATTR_EMULATE_PREPARES => false`).
  - Password hashing via `password_hash()` and verification via `password_verify()`.
  - Session regeneration (`session_regenerate_id(true)`), `HttpOnly` + `SameSite=Lax` cookies, CSRF tokens on all state-changing forms/APIs, output escaping (`htmlspecialchars`), strict trip ownership & group role verification (`authorize_trip_access()`), and rate limiting on auth & AI endpoints.
- **Multi-Agent Intelligence Architecture (`agents/`)**:
  - `destination_agent.php` — Matches MySQL destinations & attractions by user interests.
  - `itinerary_agent.php` — Schedules day-wise slots tuned by travel pace (`Relaxed`, `Balanced`, `Fast-paced`).
  - `budget_agent.php` — Calculates total & per-person splits across 6 categories and flags budget overruns.
  - `route_agent.php` — Orders itinerary stops and projects coordinates onto the map explorer.
  - `group_agent.php` — Syncs group roles (`organiser`, `member`) and shared preferences.
  - `orchestrator.php` — Coordinates all 5 logical agents, resolves conflicts, persists trips to MySQL, and supports optional server-side AI API integration or a clearly labelled **Rule-Based Demonstration Mode**.

---

## 2. Project Folder Structure

```text
TravelGenie/
├── index.php                  # Page 1: Landing Page & Quick-Trip Search
├── register.php               # Page 2A: User Registration
├── login.php                  # Page 2B: User Login & Remember-Me
├── forgot_password.php        # Password Recovery Notice / Token Flow
├── logout.php                 # Session & Cookie Termination
├── profile.php                # Page 13: User Profile, Avatar Upload & Preferences
├── dashboard/index.php        # Page 3: Personalised User Dashboard
├── trips/
│   ├── index.php              # Page 12: My Trips Management
│   ├── create.php             # Page 4: 7-Step Smart Trip Creation Wizard
│   ├── edit.php               # Edit Trip Details
│   ├── delete.php             # Delete Trip (Owner + CSRF)
│   ├── duplicate.php          # Clone Trip & Itinerary into Drafts
│   └── map.php                # Page 10: Interactive Map & Route Explorer
├── itinerary/view.php         # Page 7: Smart Day-Wise Vertical Timeline
├── budget/index.php           # Page 8: Smart Budget Planner & Chart.js Analytics
├── destinations/
│   ├── index.php              # Page 9A: Destination Discovery & Search
│   └── details.php            # Page 9B: Destination Details & Attractions
├── group/workspace.php        # Page 11: Group Collaboration & Invitations
├── assistant/chat.php         # Page 5 & 6: AI Assistant & Multi-Agent Console
├── admin/dashboard.php        # Page 14: Role-Protected Admin Console
├── agents/                    # 5 Logical Agents + Central Orchestrator
├── api/                       # JSON Endpoints (assistant, itinerary, budget, destinations, trips)
├── config/                    # Environment & PDO Database Connection
├── includes/                  # Auth, Security, Brand Logo, Header, Navbar, Sidebar, Footer
├── assets/                    # CSS Design System, JS Helpers, SVG Logo & Favicon
└── database/travelgenie.sql   # Complete MySQL Schema & Seed Data
```

---

## 3. Local Setup Guide (XAMPP on Windows)

1. **Install XAMPP**:
   - Download and install XAMPP (PHP 8.1+ recommended) from https://www.apachefriends.org/.
2. **Start Services**:
   - Open **XAMPP Control Panel** and click **Start** for **Apache** and **MySQL**.
3. **Place the Project Folder**:
   - Copy the `TravelGenie` folder into `C:\xampp\htdocs\TravelGenie`.
4. **Import the MySQL Database**:
   - Open `http://localhost/phpmyadmin` in your browser.
   - Click **Import** → Choose `C:\xampp\htdocs\TravelGenie\database\travelgenie.sql` → Click **Go**.
   - This creates the `travelgenie` database, 18 relational tables, indexes, foreign keys, and demonstration seed records.
5. **Configure Environment (`config/env.php`)**:
   - Default XAMPP settings (`DB_HOST = 127.0.0.1`, `DB_NAME = travelgenie`, `DB_USER = root`, `DB_PASS = ''`) work out of the box.
   - **Optional AI API**: Set `AI_PROVIDER`, `AI_API_KEY`, `AI_API_ENDPOINT`, and `AI_MODEL` inside `config/env.php`. When left blank, TravelGenie operates in clearly labelled **Rule-Based Demonstration Mode**.
   - **Optional Maps API**: `trips/map.php` uses OpenStreetMap/Leaflet by default without fabricating live traffic or transit times.
6. **Launch TravelGenie**:
   - Visit `http://localhost/TravelGenie/` in your browser.

### Seeded Demo Accounts
- **Traveller**: `demo@travelgenie.ai` (Seed password: `password` — change in Profile Settings after sign-in)
- **Administrator**: `admin@travelgenie.ai` (Seed password: `password` — change in Profile Settings after sign-in)

---

## 4. Verification & Test Checklist

1. Register a new user at `/register.php` and confirm redirect to `/dashboard/index.php`.
2. Attempt duplicate email registration and verify server validation blocks it.
3. Test login with correct and incorrect credentials at `/login.php`.
4. Create a multi-step trip at `/trips/create.php` (verify invalid date validation and MySQL persistence).
5. Edit, duplicate, and delete a trip from `/trips/index.php`.
6. View, add, edit, reorder, add day, and regenerate itinerary items at `/itinerary/view.php`.
7. Add, edit, and delete estimated vs. actual expenses in `/budget/index.php` and verify Chart.js updates + overrun warnings.
8. Search destinations and toggle favourites in `/destinations/index.php`.
9. Send prompts in `/assistant/chat.php` and convert a structured plan into a saved MySQL trip.
10. Inspect route stops in `/trips/map.php`.
11. Invite a companion, accept an invitation, and test member vs. organiser permissions in `/group/workspace.php`.
12. Attempt accessing `/admin/dashboard.php` as a standard user (must redirect with access denied) and verify full management when logged in as Admin.
13. Test graceful error handling when MySQL is stopped.
