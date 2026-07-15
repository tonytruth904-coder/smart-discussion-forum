package com.smartforum.desktop.controllers;

import com.smartforum.desktop.App;
import com.smartforum.desktop.models.DashboardSummary;
import com.smartforum.desktop.services.ApiClient;
import com.smartforum.desktop.services.SessionManager;
import javafx.application.Platform;
import javafx.concurrent.Task;
import javafx.fxml.FXML;
import javafx.scene.control.Alert;
import javafx.scene.control.Label;
import javafx.scene.control.ListView;
import javafx.scene.control.ProgressIndicator;

import java.time.OffsetDateTime;
import java.time.format.DateTimeFormatter;

/**
 * Backs Dashboard.fxml — the landing screen after login. Pulls its data
 * from GET /api/dashboard/summary in one round trip. The sidebar buttons
 * for Discussions / Quizzes / Members / Sync are wired to navigate() calls
 * that will resolve once those screens land in the next delivery part;
 * for now they show a short "coming next" notice rather than doing nothing.
 */
public class DashboardController {

    @FXML private Label welcomeLabel;
    @FXML private Label groupsCountLabel;
    @FXML private Label quizzesDueLabel;
    @FXML private Label avgScoreLabel;
    @FXML private Label unreadLabel;
    @FXML private ListView<String> groupsList;
    @FXML private ListView<String> quizzesList;
    @FXML private ListView<String> notificationsList;
    @FXML private ProgressIndicator loadingSpinner;

    private final ApiClient api = new ApiClient();

    @FXML
    private void initialize() {
        var user = SessionManager.getInstance().getCurrentUser();
        welcomeLabel.setText("Welcome back, " + (user != null ? firstName(user.getName()) : "") + " 👋");
        loadSummary();
    }

    private void loadSummary() {
        loadingSpinner.setVisible(true);
        Task<DashboardSummary> task = new Task<>() {
            @Override
            protected DashboardSummary call() throws Exception {
                return api.getDashboardSummary();
            }
        };
        task.setOnSucceeded(e -> Platform.runLater(() -> {
            loadingSpinner.setVisible(false);
            populate(task.getValue());
        }));
        task.setOnFailed(e -> Platform.runLater(() -> {
            loadingSpinner.setVisible(false);
            groupsList.getItems().setAll("Couldn't load groups — check your connection.");
        }));
        new Thread(task, "dashboard-summary-request").start();
    }

    private void populate(DashboardSummary summary) {
        groupsCountLabel.setText(String.valueOf(summary.groups.size()));
        quizzesDueLabel.setText(String.valueOf(summary.upcomingQuizzes.size()));
        avgScoreLabel.setText(summary.averageScore == null ? "—" : Math.round(summary.averageScore) + "%");
        unreadLabel.setText(String.valueOf(summary.unreadNotificationCount));

        groupsList.getItems().setAll(
                summary.groups.stream()
                        .map(g -> g.name + "  ·  " + g.topicCount + " topic(s)")
                        .toList());

        DateTimeFormatter fmt = DateTimeFormatter.ofPattern("EEE d MMM, HH:mm");
        quizzesList.getItems().setAll(
                summary.upcomingQuizzes.stream()
                        .map(q -> q.title + "  ·  " + formatIso(q.startTime, fmt) + "  ·  " + q.durationMinutes + "min")
                        .toList());

        notificationsList.getItems().setAll(
                summary.recentNotifications.stream()
                        .map(n -> (n.read ? "" : "● ") + n.message)
                        .toList());
    }

    private String formatIso(String iso, DateTimeFormatter fmt) {
        try {
            return OffsetDateTime.parse(iso).format(fmt);
        } catch (Exception e) {
            return iso;
        }
    }

    private String firstName(String fullName) {
        if (fullName == null || fullName.isBlank()) return "";
        return fullName.split(" ")[0];
    }

    // ---- sidebar navigation ----

    @FXML private void goToDiscussions() { notReadyYet(); }
    @FXML private void goToQuizzes() { notReadyYet(); }
    @FXML private void goToMembers() { notReadyYet(); }
    @FXML private void goToSync() { notReadyYet(); }

    private void notReadyYet() {
        Alert alert = new Alert(Alert.AlertType.INFORMATION,
                "This screen ships in the next code delivery (Discussions / Quizzes / Members / Sync).",
                javafx.scene.control.ButtonType.OK);
        alert.setHeaderText(null);
        alert.showAndWait();
    }

    @FXML
    private void handleLogout() {
        api.logout();
        App.navigate("/fxml/Login.fxml");
    }

    @FXML
    private void handleRefresh() {
        loadSummary();
    }
}
