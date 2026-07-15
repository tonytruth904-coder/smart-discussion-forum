# Smart Discussion Forum — Java Desktop Client (Part 1)

JavaFX implementation of the Java GUI Subsystem described in the SDD
(section 3.1.1). This first delivery covers the four screens requested:

```
src/main/java/com/smartforum/desktop/
├── App.java                      # launcher, scene navigation
├── controllers/
│   ├── LoginController.java
│   ├── RegistrationController.java
│   ├── ForgotPasswordController.java
│   └── DashboardController.java
├── models/
│   ├── User.java
│   └── DashboardSummary.java
└── services/
    ├── ApiClient.java            # REST calls to the Laravel backend
    ├── ApiException.java
    └── SessionManager.java       # in-memory JWT + current user

src/main/resources/
├── fxml/  (Login, Registration, ForgotPassword, Dashboard)
└── css/theme.css
```

## Running it

```
mvn clean javafx:run
```

By default the client talks to `http://localhost:8000/api` (a local
`php artisan serve`). Point it elsewhere with:

```
mvn clean javafx:run -Dsdf.api.base=https://your-domain.com/api
```

## Endpoints this client expects from the Laravel Backend

| Method | Path                     | Used by                     |
|--------|--------------------------|------------------------------|
| POST   | /api/register            | RegistrationController       |
| POST   | /api/onboard              | RegistrationController       |
| POST   | /api/login                | LoginController              |
| POST   | /api/password/forgot      | ForgotPasswordController     |
| POST   | /api/password/reset       | ForgotPasswordController     |
| GET    | /api/dashboard/summary    | DashboardController          |

`password/forgot` and `password/reset` extend the SDD's original
Appendix B list — added so the ForgotPassword screen is fully
functional; the Laravel API delivery (next part) will implement them
alongside the documented endpoints.

## What's next

- Discussions screen (createTopic / postMessage / filterTopic / exportToPDF)
- Quiz screens (create/publish for lecturers, timed attempt for students)
- Members screen (issueWarning / blacklist) for admins
- SQLite-backed `OfflineCacheService` + `SyncManager` for offline posting
- The Laravel backend itself: migrations, models, controllers, routes
