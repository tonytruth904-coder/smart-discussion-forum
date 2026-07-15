package com.smartforum.desktop.controllers;

import com.smartforum.desktop.App;
import com.smartforum.desktop.models.User;
import com.smartforum.desktop.services.ApiClient;
import com.smartforum.desktop.services.ApiException;
import javafx.application.Platform;
import javafx.concurrent.Task;
import javafx.fxml.FXML;
import javafx.scene.control.Button;
import javafx.scene.control.Label;
import javafx.scene.control.PasswordField;
import javafx.scene.control.TextField;

/**
 * Backs Login.fxml. Calls ApiClient.login(), which implements
 * IUserManager.login() from SDD section 5.1.2 — including surfacing
 * the account-blacklisted error state distinctly from bad credentials.
 */
public class LoginController {

    @FXML private TextField emailField;
    @FXML private PasswordField passwordField;
    @FXML private Label errorLabel;
    @FXML private Button loginButton;

    private final ApiClient api = new ApiClient();

    @FXML
    private void initialize() {
        errorLabel.setText("");
        passwordField.setOnAction(e -> handleLogin());
    }

    @FXML
    private void handleLogin() {
        String email = emailField.getText().trim();
        String password = passwordField.getText();

        if (email.isEmpty() || password.isEmpty()) {
            errorLabel.setText("Enter both your email and password.");
            return;
        }

        setBusy(true);
        Task<User> task = new Task<>() {
            @Override
            protected User call() throws Exception {
                return api.login(email, password);
            }
        };
        task.setOnSucceeded(e -> Platform.runLater(() -> App.navigate("/fxml/Dashboard.fxml")));
        task.setOnFailed(e -> Platform.runLater(() -> {
            setBusy(false);
            Throwable ex = task.getException();
            if (ex instanceof ApiException apiEx && apiEx.isUnauthorized()) {
                errorLabel.setText(apiEx.getMessage()); // e.g. "Account blacklisted until ..."
            } else {
                errorLabel.setText("Couldn't reach the server. Check your connection and try again.");
            }
        }));
        new Thread(task, "login-request").start();
    }

    @FXML
    private void goToRegister() {
        App.navigate("/fxml/Registration.fxml");
    }

    @FXML
    private void goToForgotPassword() {
        App.navigate("/fxml/ForgotPassword.fxml");
    }

    private void setBusy(boolean busy) {
        loginButton.setDisable(busy);
        loginButton.setText(busy ? "Signing in…" : "Login");
    }
}
