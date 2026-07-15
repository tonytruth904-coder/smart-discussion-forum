package com.smartforum.desktop.services;

import com.smartforum.desktop.models.User;

/**
 * Holds the JWT issued by POST /api/login and the current user for the
 * lifetime of the desktop session (see SDD Appendix C — Api Authentication
 * Protocol Flow). Intentionally in-memory only: the token is never written
 * to disk, matching "Delivery and Storage: ... stores it in volatile
 * local memory for the duration of the session."
 */
public final class SessionManager {

    private static final SessionManager INSTANCE = new SessionManager();

    private String jwtToken;
    private User currentUser;

    private SessionManager() {}

    public static SessionManager getInstance() {
        return INSTANCE;
    }

    public void startSession(String token, User user) {
        this.jwtToken = token;
        this.currentUser = user;
    }

    public void clear() {
        this.jwtToken = null;
        this.currentUser = null;
    }

    public boolean isAuthenticated() {
        return jwtToken != null && currentUser != null;
    }

    public String getJwtToken() {
        return jwtToken;
    }

    public User getCurrentUser() {
        return currentUser;
    }
}
