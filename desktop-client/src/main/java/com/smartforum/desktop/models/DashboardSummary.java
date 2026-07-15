package com.smartforum.desktop.models;

import com.fasterxml.jackson.annotation.JsonIgnoreProperties;
import java.util.List;

/**
 * Response shape for GET /api/dashboard/summary — an aggregate endpoint
 * this desktop client expects the Laravel Backend to expose so the
 * Dashboard screen can render in a single round trip.
 */
@JsonIgnoreProperties(ignoreUnknown = true)
public class DashboardSummary {

    public List<GroupSummary> groups;
    public List<QuizSummary> upcomingQuizzes;
    public List<NotificationItem> recentNotifications;
    public int unreadNotificationCount;
    public Double averageScore;

    @JsonIgnoreProperties(ignoreUnknown = true)
    public static class GroupSummary {
        public String id;
        public String name;
        public int topicCount;
    }

    @JsonIgnoreProperties(ignoreUnknown = true)
    public static class QuizSummary {
        public String id;
        public String title;
        public String startTime; // ISO 8601
        public int durationMinutes;
        public String status; // draft | announced | closed
    }

    @JsonIgnoreProperties(ignoreUnknown = true)
    public static class NotificationItem {
        public String id;
        public String message;
        public boolean read;
        public String sentAt;
    }
}
