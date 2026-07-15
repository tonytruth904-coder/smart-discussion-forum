package com.smartforum.desktop.models;

import com.fasterxml.jackson.annotation.JsonIgnoreProperties;

/** Mirrors the User entity described in SDD section 4.2 (Data Dictionary). */
@JsonIgnoreProperties(ignoreUnknown = true)
public class User {

    private String id;
    private String name;
    private String email;
    private String role;          // Student | Lecturer | Administrator
    private String accountStatus; // PENDING | ACTIVE | DECLINED | BLACKLISTED
    private int warningCount;
    private String blacklistExpiry; // ISO date-time, nullable

    public User() {}

    public String getId() { return id; }
    public void setId(String id) { this.id = id; }

    public String getName() { return name; }
    public void setName(String name) { this.name = name; }

    public String getEmail() { return email; }
    public void setEmail(String email) { this.email = email; }

    public String getRole() { return role; }
    public void setRole(String role) { this.role = role; }

    public String getAccountStatus() { return accountStatus; }
    public void setAccountStatus(String accountStatus) { this.accountStatus = accountStatus; }

    public int getWarningCount() { return warningCount; }
    public void setWarningCount(int warningCount) { this.warningCount = warningCount; }

    public String getBlacklistExpiry() { return blacklistExpiry; }
    public void setBlacklistExpiry(String blacklistExpiry) { this.blacklistExpiry = blacklistExpiry; }

    public boolean isBlacklisted() { return "BLACKLISTED".equalsIgnoreCase(accountStatus); }
}
