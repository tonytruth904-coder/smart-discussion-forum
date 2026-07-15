package com.smartforum.desktop.controllers;

import com.smartforum.desktop.App;
import com.smartforum.desktop.models.User;
import com.smartforum.desktop.services.ApiClient;
import com.smartforum.desktop.services.ApiException;
import javafx.application.Platform;
import javafx.concurrent.Task;
import javafx.fxml.FXML;
import javafx.scene.control.*;

/**
 * Backs Registration.fxml. Implements the register() -> onboard() flow
 * from SDD section 5.1.1 / 5.1.3: after the account is created the user
 * must accept the platform rules before the account becomes ACTIVE.
 */
public class RegistrationController {

    @FXML private TextField fullNameField;
    @FXML private TextField emailField;
    @FXML private TextField usernameField;
    @FXML private PasswordField passwordField;
    @FXML private PasswordField confirmPasswordField;
    @FXML private ComboBox<String> roleCombo;
    @FXML private CheckBox agreeRulesCheck;
    @FXML private Label errorLabel;
    @FXML private Button registerButton;

    private final ApiClient api = new ApiClient();

    @FXML
    private void initialize() {
        errorLabel.setText("");
        roleCombo.getItems().addAll("Student", "Lecturer");
        roleCombo.getSelectionModel().selectFirst();
    }

    @FXML
    private void handleRegister() {
        String name = fullNameField.getText().trim();
        String email = emailField.getText().trim();
        String username = usernameField.getText().trim();
        String password = passwordField.getText();
        String confirm = confirmPasswordField.getText();
        String role = roleCombo.getValue();

        if (name.isEmpty() || email.isEmpty() || username.isEmpty() || password.isEmpty()) {
            errorLabel.setText("All fields are required.");
            return;
        }
        if (!password.equals(confirm)) {
            errorLabel.setText("Passwords do not match.");
            return;
        }
        if (!agreeRulesCheck.isSelected()) {
            errorLabel.setText("You must accept the platform rules to continue.");
            return;
        }

        setBusy(true);
        Task<User> registerTask = new Task<>() {
            @Override
            protected User call() throws Exception {
                User created = api.register(name, email, username, password, role);
                api.onboard(created.getId(), true); // checkbox above already captured agreement
                return created;
            }
        };
        registerTask.setOnSucceeded(e -> Platform.runLater(() -> {
            showInfo("Account registered successfully. Please log in.");
            App.navigate("/fxml/Login.fxml");
        }));
        registerTask.setOnFailed(e -> Platform.runLater(() -> {
            setBusy(false);
            Throwable ex = registerTask.getException();
            if (ex instanceof ApiException apiEx && apiEx.isConflict()) {
                errorLabel.setText("An account with that email already exists.");
            } else {
                errorLabel.setText("Registration failed. Please try again.");
            }
        }));
        new Thread(registerTask, "register-request").start();
    }

    @FXML
    private void goToLogin() {
        App.navigate("/fxml/Login.fxml");
    }

    private void setBusy(boolean busy) {
        registerButton.setDisable(busy);
        registerButton.setText(busy ? "Creating account…" : "Register");
    }

    private void showInfo(String message) {
        Alert alert = new Alert(Alert.AlertType.INFORMATION, message, ButtonType.OK);
        alert.setHeaderText(null);
        alert.showAndWait();
    }
}
