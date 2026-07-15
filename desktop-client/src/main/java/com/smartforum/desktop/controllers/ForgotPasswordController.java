package com.smartforum.desktop.controllers;

import com.smartforum.desktop.App;
import com.smartforum.desktop.services.ApiClient;
import javafx.application.Platform;
import javafx.concurrent.Task;
import javafx.fxml.FXML;
import javafx.scene.control.Button;
import javafx.scene.control.Label;
import javafx.scene.control.PasswordField;
import javafx.scene.control.TextField;

/**
 * Backs ForgotPassword.fxml. Two-step flow against the extended
 * password-reset endpoints (POST /api/password/forgot,
 * POST /api/password/reset) documented alongside ApiClient.
 */
public class ForgotPasswordController {

    @FXML private TextField emailField;
    @FXML private TextField resetTokenField;
    @FXML private PasswordField newPasswordField;
    @FXML private Label statusLabel;
    @FXML private Button sendLinkButton;
    @FXML private Button resetButton;

    private final ApiClient api = new ApiClient();

    @FXML
    private void initialize() {
        statusLabel.setText("");
        resetTokenField.setDisable(true);
        newPasswordField.setDisable(true);
        resetButton.setDisable(true);
    }

    @FXML
    private void handleSendLink() {
        String email = emailField.getText().trim();
        if (email.isEmpty()) {
            statusLabel.setText("Enter the email associated with your account.");
            return;
        }
        sendLinkButton.setDisable(true);
        Task<Void> task = new Task<>() {
            @Override
            protected Void call() throws Exception {
                api.forgotPassword(email);
                return null;
            }
        };
        task.setOnSucceeded(e -> Platform.runLater(() -> {
            statusLabel.setText("If that email exists, a reset code has been sent.");
            resetTokenField.setDisable(false);
            newPasswordField.setDisable(false);
            resetButton.setDisable(false);
            sendLinkButton.setDisable(false);
        }));
        task.setOnFailed(e -> Platform.runLater(() -> {
            statusLabel.setText("Couldn't send the reset email right now. Try again shortly.");
            sendLinkButton.setDisable(false);
        }));
        new Thread(task, "forgot-password-request").start();
    }

    @FXML
    private void handleReset() {
        String token = resetTokenField.getText().trim();
        String newPassword = newPasswordField.getText();
        if (token.isEmpty() || newPassword.isEmpty()) {
            statusLabel.setText("Enter the reset code and a new password.");
            return;
        }
        resetButton.setDisable(true);
        Task<Void> task = new Task<>() {
            @Override
            protected Void call() throws Exception {
                api.resetPassword(token, newPassword);
                return null;
            }
        };
        task.setOnSucceeded(e -> Platform.runLater(() -> {
            statusLabel.setText("Password updated — you can log in now.");
            App.navigate("/fxml/Login.fxml");
        }));
        task.setOnFailed(e -> Platform.runLater(() -> {
            statusLabel.setText("That code is invalid or has expired.");
            resetButton.setDisable(false);
        }));
        new Thread(task, "reset-password-request").start();
    }

    @FXML
    private void goToLogin() {
        App.navigate("/fxml/Login.fxml");
    }
}
