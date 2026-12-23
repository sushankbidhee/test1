# HRMS build prompts

## Before you start

1. `docs/modules.md` holds the feature list; the prompts refer to its numbers. Module 28 (SaaS) is out of scope.
2. `CLAUDE.md` is in the project root.
3. Run one prompt per session, in order. Type `/clear` between them. Units 0 and 1 are already done in the starter: run them only as a check.

**Note:** when a unit needs something a later unit provides, leave a nullable column or an interface for it and say so. The later unit connects it. 4. Read the plan before you approve it. Try the screens, then commit. 5. If a unit is too big to finish, reply: `Split this into smaller parts and build only the first.`

## A. Foundation

Do these in order before any HR module. They change every table and screen.

### 0. Get the project running

```text
Build unit 0: Get the project running. Follow CLAUDE.md.
Rules: Do not add features. Run composer install, migrate, `composer test`, `npx tsc --noEmit`, `npx vp check` and `npm run build`. Fix one error at a time and explain it.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 1. UUID keys (verify only)

```text
Build unit 1: UUID keys everywhere. Follow CLAUDE.md.
Rules: Already converted. Verify that tests/Unit/ArchitectureTest.php passes and that sign-in, passkeys, API tokens and Department CRUD work. Report problems before changing anything. Packages added later (for example permissions) must use UUID keys too.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 2. Audit log

```text
Build unit 2: Audit log. Follow CLAUDE.md.
Scope: module 27, features 17; module 2, features 36 in docs/modules.md.
Rules: Record every create, update, delete and restore of every model, plus sign-in, failed sign-in, sign-out, role and permission changes, approvals, exports and fiscal-year changes. Each entry stores: who, when, company, fiscal year, IP address, browser, URL, a request id, the record type and id, and the old and new value of every changed field. Bulk writes (insertMany, upsertMany, updateWhere, deleteWhere, imports) skip model events, so Core must audit them too. Passwords, tokens and secrets are never stored; bank, identity and salary values are masked in the viewer and only shown with a permission. The log is append-only: no edit or delete in the application, and a permission is needed to read it. Provide an Auditable trait for models, a history tab on every record showing old versus new values, and a searchable audit screen filtered by user, record, company, action and date. Entries are written in the same transaction as the change. Test that a rolled-back change leaves no entry and every write path is logged. Company, fiscal year, approvals and roles do not exist yet: keep nullable columns and a way for later units to fill and log them. Audit bulk writes by listening to the RepositoryBulkWritten event.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 3. Group, companies and access scope

```text
Build unit 3: Group, companies and access scope. Follow CLAUDE.md.
Scope: module 1, features 2 in docs/modules.md.
Rules: One installation for one organization, no SaaS tenancy and no tenant_id. The organization is a group of companies that can have subsidiaries (a tree through parent_id), or a single company. Every company has a unique `code`: a short, simple, memorable string (uppercase letters and digits, 2 to 10 characters, for example CHD or CHDHOTEL), separate from its UUID. It is shown on screen, in reports and in generated numbers such as employee IDs, is never reused, and cannot be changed once the company has records. Add the Company tree in Modules/Organization, and in Core a BelongsToCompany trait with a global scope limiting reads and writes to the companies the signed-in user may access, an automatic company_id on create, company-aware unique/exists rules in BaseRequest, and company_id handling in insertMany and upsertMany. A user's access is one of: own company, company and subsidiaries, or all companies. Add a company switcher that is hidden when only one company exists, and a group-wide view for group roles. With no accessible company, queries return nothing. A single-company install must work with no extra setup. Before coding, ask me which master data is shared across the group and which is per company (designations, grades, leave and salary policies, holidays, employee ID format), and whether an employee ID is unique per company or across the group. Test that a user cannot read, change, delete or reference another company's records, including through cached results. Add company_id to existing tables (departments, sequences). Check that repository cache keys differ between users with different company access.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 4. Users, roles and permissions

```text
Build unit 4: Users, roles and permissions. Follow CLAUDE.md.
Scope: module 27, features 1-10,12-13,15-16 in docs/modules.md.
Rules: Use spatie/laravel-permission with several roles per user and UUID keys. Permission names come from each module's config/permissions.php. A role assignment carries a record scope (self, team, department, branch, all) inside the user's company reach from unit 3. Protect administrator accounts from lower roles. Replace the super-admin-only gates in CoreServiceProvider.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 5. Shared UI and files

```text
Build unit 5: Shared UI and files. Follow CLAUDE.md.
Scope: module 22, features 1-6,22-25 in docs/modules.md.
Rules: Extend ResourceForm and FormField with multiselect, time and file fields (checkbox exists as boolean), a searchable server-side select for long lists (options are capped at 100), and tabs and detail pages. Private file storage with authorised downloads and versions.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 6. Nepal calendar, money and settings

```text
Build unit 6: Nepal calendar, money and settings. Follow CLAUDE.md.
Scope: module 27, features 18-24 in docs/modules.md.
Rules: Bikram Sambat and Gregorian dates using a maintained library (propose it first), stored as Gregorian and shown in the user's chosen calendar. NPR with decimal types, never floats. Time zone Asia/Kathmandu.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 7. Approval workflow engine

```text
Build unit 7: Approval workflow engine. Follow CLAUDE.md.
Scope: module 26, features 8-19,21-22 in docs/modules.md.
Rules: Reusable multi-level, sequential, parallel, conditional and delegated approvals with escalation and history. A step can require approvals from several different users holding different roles. The requester can never approve their own request. Later modules must use this, not their own approval code. Every decision is audited.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 8. Notifications

```text
Build unit 8: Notifications. Follow CLAUDE.md.
Scope: module 25, features 1-2,6-12 in docs/modules.md.
Rules: In-app and email through queued Laravel notifications, with templates in English and Nepali and user preferences. SMS, push and WhatsApp come later.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 9. Fiscal years per company

```text
Build unit 9: Fiscal years per company. Follow CLAUDE.md.
Scope: module 27, features 25; module 7, features 85 in docs/modules.md.
Rules: Each company has its own fiscal years and its own active year, so company A can work in 2082/83 while company B works in 2083/84. Nepal's year runs from Shrawan to Ashadh and is labelled like 2082/83. Table fiscal_years: company, code (unique per company), start and end dates (entered in Bikram Sambat, stored as Gregorian), status (draft, open, closed). One active year per company; no overlaps. Each user has a working year per company, defaulting to the company's active year, shown in the page header. CONDITION 1, older year: when a company makes an older year active, or a user switches to a year older than the active one, show a confirmation, then a persistent banner while working there, saying that changes may not be reflected in the current fiscal year and may cause wrong calculations. The user may continue and make changes. Audit the switch, tag changes made in an older year, and notify users with the fiscal-year manager role when a company's active year is moved back. CONDITION 2, closing: closing a year and unlocking a closed year are requests approved through the approval engine by several users holding different roles, configured per company (default two roles, for example finance manager and HR director; ask me). A reason is required. Once a year is closed, nothing dated in it can be created, changed, deleted, restored or imported. Enforce this on the server in Core (a FiscalYearGuard used by model events, repository bulk writes, queued jobs and imports), not only in the screens. Closed years show records read-only with a Closed badge, and reports and exports still work. Unlocking needs the same multi-role approval with a reason, is audited with every approver, and the year must be closed again afterwards (ask me whether it should lock again automatically). Closing first checks that nothing is pending (checks configurable). Every later module declares which date decides a record's fiscal year and uses the guard. Tests: independent years per company, closed year blocks every write path, approval rules, the older-year banner. Implement the guard as a Core WriteGuard so bulk repository writes are covered. Raw DB::table writes bypass it: do not use them on dated records.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

## B. Organization and employees

### 10. Company profiles and branding

```text
Build unit 10: Company profiles and branding. Follow CLAUDE.md.
Scope: module 1, features 1,3-4 in docs/modules.md.
Rules: Extend the Company tree. Each company has its own registration number, PAN, logo, payroll and statutory registrations. Registration numbers and PAN are unique. Display the company code everywhere a company is named.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 11. Branches and locations

```text
Build unit 11: Branches and locations. Follow CLAUDE.md.
Scope: module 1, features 5-6,20 in docs/modules.md.
Rules: Office and work locations hold coordinates for later geofencing.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 12. Organization units

```text
Build unit 12: Organization units. Follow CLAUDE.md.
Scope: module 1, features 7-11 in docs/modules.md.
Rules: Departments, divisions, business units, teams, sub-teams. No cycles; no deleting a unit in use. The Department module already exists: extend it, do not recreate it.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 13. Job architecture

```text
Build unit 13: Job architecture. Follow CLAUDE.md.
Scope: module 1, features 14-19 in docs/modules.md.
Rules: Designations, positions, grades, levels, categories, employment types.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 14. Cost and profit centers

```text
Build unit 14: Cost and profit centers. Follow CLAUDE.md.
Scope: module 1, features 21-22 in docs/modules.md.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 15. Calendar, working time and policies

```text
Build unit 15: Calendar, working time and policies. Follow CLAUDE.md.
Scope: module 1, features 26-29 in docs/modules.md.
Rules: Holidays and working hours vary by company and branch, with effective dates.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 16. Employee record and ID

```text
Build unit 16: Employee record and ID. Follow CLAUDE.md.
Scope: module 2, features 1-9,31,39 in docs/modules.md.
Rules: Create the Employee module with core:make-crud (there is none in the starter; if I have my own, I will add it first). Each employee belongs to one company. Configurable ID format that can include the company code (for example CHD-0001), safe under concurrent creation (use SequenceService). The directory shows only what the viewer may see.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 17. Identity and bank details

```text
Build unit 17: Identity and bank details. Follow CLAUDE.md.
Scope: module 2, features 10-15 in docs/modules.md.
Rules: Encrypt these fields and restrict them by permission. Never cache or log them.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 18. Background and documents

```text
Build unit 18: Background and documents. Follow CLAUDE.md.
Scope: module 2, features 16-24 in docs/modules.md.
Rules: Expiry dates on documents and contracts.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 19. History, transfers and hierarchy

```text
Build unit 19: History, transfers and hierarchy. Follow CLAUDE.md.
Scope: module 2, features 25-30,32-33; module 1, features 12-13,23-25 in docs/modules.md.
Rules: Effective-dated history; never overwrite past assignments. Moving an employee between companies of the group is a recorded transfer, not an edit. Prevent reporting loops. Build the org chart from this data.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 20. Profile requests, custom fields, import

```text
Build unit 20: Profile requests, custom fields, import. Follow CLAUDE.md.
Scope: module 2, features 34-38; module 27, features 30-34 in docs/modules.md.
Rules: Changes apply only after approval. Imports validate first and report errors per row.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

## C. Time and leave

### 21. Shifts and rosters

```text
Build unit 21: Shifts and rosters. Follow CLAUDE.md.
Scope: module 5, features 19-29 in docs/modules.md.
Rules: Handle night shifts that cross midnight.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 22. Attendance capture

```text
Build unit 22: Attendance capture. Follow CLAUDE.md.
Scope: module 5, features 1-4,12-18 in docs/modules.md.
Rules: Record source and location. Server time is authoritative.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 23. Attendance rules and corrections

```text
Build unit 23: Attendance rules and corrections. Follow CLAUDE.md.
Scope: module 5, features 5-6,30-37,43-48 in docs/modules.md.
Rules: Locked periods cannot change. Publish a summary that payroll consumes.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 24. Timesheets

```text
Build unit 24: Timesheets. Follow CLAUDE.md.
Scope: module 5, features 38-42 in docs/modules.md.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 25. Device attendance

```text
Build unit 25: Device attendance. Follow CLAUDE.md.
Scope: module 5, features 7-11; module 30, features 6-8 in docs/modules.md.
Rules: STOP until I give the device vendor's documentation. Imports must be safe to repeat.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 26. Leave types and policies

```text
Build unit 26: Leave types and policies. Follow CLAUDE.md.
Scope: module 6, features 1-18 in docs/modules.md.
Rules: All entitlements are configurable and effective-dated. Ask me for the company policy; never assume legal values.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 27. Balances and accrual

```text
Build unit 27: Balances and accrual. Follow CLAUDE.md.
Scope: module 6, features 19-22,37 in docs/modules.md.
Rules: Use a ledger of entries, not an editable balance number. Jobs must be safe to run twice.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 28. Leave requests and calendar

```text
Build unit 28: Leave requests and calendar. Follow CLAUDE.md.
Scope: module 6, features 23-36,38-39 in docs/modules.md.
Rules: Lock the employee when checking overlaps and balance.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

## D. Payroll

Leave repository caching off here (it is off by default). Have an accountant who knows Nepal payroll supply worked examples first; they become the tests.

### 29. Salary structures

```text
Build unit 29: Salary structures. Follow CLAUDE.md.
Scope: module 7, features 1-26 in docs/modules.md.
Rules: Versioned and effective-dated.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 30. Tax, PF, SSF and gratuity rules

```text
Build unit 30: Tax, PF, SSF and gratuity rules. Follow CLAUDE.md.
Scope: module 7, features 63-85 in docs/modules.md.
Rules: Rates, slabs and limits are effective-dated data entered by an admin. Do not supply values from memory. Stop and ask for the official figures.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 31. Payroll engine and inputs

```text
Build unit 31: Payroll engine and inputs. Follow CLAUDE.md.
Scope: module 7, features 27-48 in docs/modules.md.
Rules: Separate, ordered calculators behind one interface. Attendance, leave, loans and expenses provide inputs. Store how each line was calculated.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 32. Run, approve, lock and reverse

```text
Build unit 32: Run, approve, lock and reverse. Follow CLAUDE.md.
Scope: module 7, features 49-54 in docs/modules.md.
Rules: Locked payroll is immutable; corrections are reversals or adjustments. A payroll period belongs to a company and a fiscal year and follows that year's lock.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 33. Payslips and payments

```text
Build unit 33: Payslips and payments. Follow CLAUDE.md.
Scope: module 7, features 55-62 in docs/modules.md.
Rules: Queued bulk generation. Ask for each bank's file format.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 34. Loans and salary advances

```text
Build unit 34: Loans and salary advances. Follow CLAUDE.md.
Scope: module 14, features 1-20 in docs/modules.md.
Rules: Ledger-based repayments that feed payroll.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 35. Expenses and reimbursements

```text
Build unit 35: Expenses and reimbursements. Follow CLAUDE.md.
Scope: module 13, features 1-24 in docs/modules.md.
Rules: Approvals through the workflow engine.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 36. Benefits

```text
Build unit 36: Benefits. Follow CLAUDE.md.
Scope: module 12, features 1-25 in docs/modules.md.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

## E. Hiring and exit

### 37. Planning, requisitions and vacancies

```text
Build unit 37: Planning, requisitions and vacancies. Follow CLAUDE.md.
Scope: module 3, features 1-7 in docs/modules.md.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 38. Career portal and candidates

```text
Build unit 38: Career portal and candidates. Follow CLAUDE.md.
Scope: module 3, features 8-14,16-23,48-49 in docs/modules.md.
Rules: Public pages: rate limits, safe file uploads, consent, data retention.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 39. Interviews and assessments

```text
Build unit 39: Interviews and assessments. Follow CLAUDE.md.
Scope: module 3, features 24-33,35 in docs/modules.md.
Rules: External testing providers need their API documentation.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 40. Offers and hiring

```text
Build unit 40: Offers and hiring. Follow CLAUDE.md.
Scope: module 3, features 34,36-47; module 3, features 15 in docs/modules.md.
Rules: Converting a candidate creates the employee once only. Ask before choosing a resume parser.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 41. Onboarding

```text
Build unit 41: Onboarding. Follow CLAUDE.md.
Scope: module 4, features 1-24 in docs/modules.md.
Rules: 4.1 Onboarding list. Checklist templates and tasks.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 42. Offboarding

```text
Build unit 42: Offboarding. Follow CLAUDE.md.
Scope: module 4, features 1-26 in docs/modules.md.
Rules: 4.2 Offboarding list. Access is revoked on the last day; final settlement uses the payroll engine.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

## F. Self-service, documents and helpdesk

ESS and MSS reuse existing services. Build no second copy of any logic.

### 43. Employee self-service

```text
Build unit 43: Employee self-service. Follow CLAUDE.md.
Scope: module 8, features 1-39 in docs/modules.md.
Rules: Screens only for features already built; list the rest. A user sees only their own data.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 44. Manager self-service

```text
Build unit 44: Manager self-service. Follow CLAUDE.md.
Scope: module 9, features 1-29 in docs/modules.md.
Rules: Only the manager's own reporting line.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 45. Letter and document templates

```text
Build unit 45: Letter and document templates. Follow CLAUDE.md.
Scope: module 22, features 7-21 in docs/modules.md.
Rules: Safe placeholders, English and Nepali, no code execution in templates.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 46. Policies and form builder

```text
Build unit 46: Policies and form builder. Follow CLAUDE.md.
Scope: module 26, features 1-7,20 in docs/modules.md.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 47. Helpdesk

```text
Build unit 47: Helpdesk. Follow CLAUDE.md.
Scope: module 23, features 1-23 in docs/modules.md.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

## G. Talent and engagement

### 48. Goals, OKRs and KPIs

```text
Build unit 48: Goals, OKRs and KPIs. Follow CLAUDE.md.
Scope: module 10, features 1-17 in docs/modules.md.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 49. Reviews and appraisals

```text
Build unit 49: Reviews and appraisals. Follow CLAUDE.md.
Scope: module 10, features 18-36 in docs/modules.md.
Rules: Anonymous feedback must not be traceable through the UI or API.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 50. Learning

```text
Build unit 50: Learning. Follow CLAUDE.md.
Scope: module 11, features 1-36 in docs/modules.md.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 51. Career and succession

```text
Build unit 51: Career and succession. Follow CLAUDE.md.
Scope: module 16, features 1-22 in docs/modules.md.
Rules: Restrict access to successor and high-potential data.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 52. Engagement and grievances

```text
Build unit 52: Engagement and grievances. Follow CLAUDE.md.
Scope: module 15, features 1-25 in docs/modules.md.
Rules: Grievances and anonymous feedback are confidential.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

## H. Operations and compliance

### 53. Assets

```text
Build unit 53: Assets. Follow CLAUDE.md.
Scope: module 17, features 1-27 in docs/modules.md.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 54. Workforce planning

```text
Build unit 54: Workforce planning. Follow CLAUDE.md.
Scope: module 18, features 1-18 in docs/modules.md.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 55. Travel

```text
Build unit 55: Travel. Follow CLAUDE.md.
Scope: module 19, features 1-18 in docs/modules.md.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 56. Compliance and legal

```text
Build unit 56: Compliance and legal. Follow CLAUDE.md.
Scope: module 20, features 1-30 in docs/modules.md.
Rules: Rules are configurable. Cite no law from memory; ask me for the source.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 57. Health, safety and wellness

```text
Build unit 57: Health, safety and wellness. Follow CLAUDE.md.
Scope: module 21, features 1-22 in docs/modules.md.
Rules: Health records need their own permission and encryption.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

## I. Administration, reporting and integrations

### 58. Security and system administration

```text
Build unit 58: Security and system administration. Follow CLAUDE.md.
Scope: module 27, features 11,14,25-29,35-39 in docs/modules.md.
Rules: Field permissions, MFA, SSO, retention, backups with a tested restore, API keys, signed webhooks.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 59. Reports and analytics

```text
Build unit 59: Reports and analytics. Follow CLAUDE.md.
Scope: module 24, features 1-36 in docs/modules.md.
Rules: Permission-scoped, queued exports. No invented predictions.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 60. Remaining notifications

```text
Build unit 60: Remaining notifications. Follow CLAUDE.md.
Scope: module 25, features 3-5,13-24 in docs/modules.md.
Rules: Ask which SMS and WhatsApp providers.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 61. Third-party integrations

```text
Build unit 61: Third-party integrations. Follow CLAUDE.md.
Scope: module 30, features 1-5,9-26 in docs/modules.md.
Rules: One integration per session, only with its documentation.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

## J. AI and mobile

Last, once the data and permissions are trustworthy.

### 62. AI assistance

```text
Build unit 62: AI assistance. Follow CLAUDE.md.
Scope: module 31, features 1-25 in docs/modules.md.
Rules: One feature per session. Ask before sending personal data to any provider. A human makes every employment decision.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 63. Mobile app

```text
Build unit 63: Mobile app. Follow CLAUDE.md.
Scope: module 29, features 1-28 in docs/modules.md.
Rules: A separate React Native project using the API. First add token login, then build screens. Plan offline sync before coding.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

## K. Finishing

Run these after the features you need are built, and again before each release. Unit 64 can run earlier.

### 64. Role-based dashboards

```text
Build unit 64: Role-based dashboards. Follow CLAUDE.md.
Rules: Home screen for employee, manager, HR and finance, showing only built features and only data the viewer may see. Replace the starter dashboard. Charts use theme tokens.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 65. Accessibility, language and performance review

```text
Build unit 65: Accessibility, language and performance review. Follow CLAUDE.md.
Rules: Keyboard use, focus, labels, contrast in light and dark for custom brand colors, 390px layouts, no untranslated text (including every validation message and Nepali fonts in PDFs), no N+1 queries, indexes for filtered columns. List findings first.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 66. Security hardening review

```text
Build unit 66: Security hardening review. Follow CLAUDE.md.
Rules: Authorization on every route, company isolation, rate limits, file uploads, mass assignment, secrets, security headers, dependency audit. Report findings by severity before fixing.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 67. Deployment, backups and monitoring

```text
Build unit 67: Deployment, backups and monitoring. Follow CLAUDE.md.
Rules: Production .env checklist, Redis for cache and queues, queue workers, scheduler, HTTPS, config and route cache, automated backups with a tested restore, error monitoring, update and rollback steps. Ask where it will be hosted.
First show the plan, tables, assumptions and questions. Wait for my approval.
```

### 68. Demo data and release check

```text
Build unit 68: Demo data and release check. Follow CLAUDE.md.
Rules: Seeders with invented data only, then walk each role through hire, attendance, leave, payroll and exit on a clean install. Record what fails.
First show the plan, tables, assumptions and questions. Wait for my approval.
```
