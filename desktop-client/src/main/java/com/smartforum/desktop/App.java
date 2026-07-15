package com.smartforum.desktop;

import javafx.application.Application;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.stage.Stage;

import java.io.IOException;
import java.util.Objects;

/**
 * Entry point for the Java GUI Subsystem (see SDD section 3.1.1).
 * Responsible for offline-capable presentation; talks to the Laravel
 * Backend exclusively through {@link com.smartforum.desktop.services.ApiClient}.
 */
public class App extends Application {

    private static Stage primaryStage;

    @Override
    public void start(Stage stage) {
        primaryStage = stage;
        stage.setTitle("Smart Discussion Forum");
        stage.setMinWidth(1000);
        stage.setMinHeight(680);
        navigate("/fxml/Login.fxml");
        stage.show();
    }

    /**
     * Swaps the root of the primary stage to the given FXML view.
     * Every controller in this app calls back into this method to
     * move between Login / Registration / ForgotPassword / Dashboard.
     */
    public static void navigate(String fxmlPath) {
        try {
            FXMLLoader loader = new FXMLLoader(App.class.getResource(fxmlPath));
            Parent root = loader.load();
            Scene scene = new Scene(root, 1000, 680);
            scene.getStylesheets().add(
                    Objects.requireNonNull(App.class.getResource("/css/theme.css")).toExternalForm());
            primaryStage.setScene(scene);
        } catch (IOException e) {
            throw new RuntimeException("Failed to load view: " + fxmlPath, e);
        }
    }

    public static Stage getPrimaryStage() {
        return primaryStage;
    }

    public static void main(String[] args) {
        launch(args);
    }
}
