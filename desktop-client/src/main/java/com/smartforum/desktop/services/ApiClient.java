package com.smartforum.desktop.services;

import com.fasterxml.jackson.databind.JsonNode;
import com.fasterxml.jackson.databind.ObjectMapper;
import com.smartforum.desktop.models.DashboardSummary;
import com.smartforum.desktop.models.User;

import java.io.IOException;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.time.Duration;
import java.util.Map;

/**
 * Talks to the Laravel Backend Subsystem exclusively via REST (SDD 3.1.3).
 * Every public method here corresponds to one IUserManager / IQuizManager /
 * IForumManager operation from section 5 of the SDD. Real-time push
 * (notifications, live thread updates) is handled separately by
 * {@link RealtimeClient} over WebSocket.
 */
public class ApiClient {

    /** Change to your deployed API origin; defaults to the local Laravel dev server. */
    private static final String BASE_URL = System.getProperty("sdf.api.base", "http://localhost:8000/api");

    private final HttpClient http = HttpClient.newBuilder()
            .connectTimeout(Duration.ofSeconds(10))
            .build();
    private final ObjectMapper mapper = new ObjectMapper();

    // ---------------------------------------------------------------
    // IUserManager
    // ---------------------------------------------------------------

    /** POST /api/register — createTopic-style flow: creates a PENDING user, caller must then call onboard(). */
    public User register(String name, String email, String username, String password, String role) throws ApiException, IOException, InterruptedException {
        Map<String, Object> body = Map.of(
                "name", name, "email", email, "username", username,
                "password", password, "role", role);
        JsonNode json = postJson("/register", body, false);
        return mapper.treeToValue(json.get("user"), User.class);
    }

    /** POST /api/onboard — records acceptance/decline of the platform rules. */
    public boolean onboard(String userId, boolean agree) throws ApiException, IOException, InterruptedException {
        Map<String, Object> body = Map.of("userId", userId, "response", agree ? "AGREE" : "DECLINE");
        JsonNode json = postJson("/onboard", body, false);
        return "ACTIVE".equalsIgnoreCase(json.get("status").asText());
    }

    /**
     * POST /api/login — on success starts the session; on 401 the caller
     * should surface the server's blacklist / invalid-credentials message
     * (see SDD 5.1.2).
     */
    public User login(String email, String password) throws ApiException, IOException, InterruptedException {
        Map<String, Object> body = Map.of("email", email, "password", password);
        JsonNode json = postJson("/login", body, false);
        String token = json.get("token").asText();
        User user = mapper.treeToValue(json.get("user"), User.class);
        SessionManager.getInstance().startSession(token, user);
        return user;
    }

    /** POST /api/password/forgot — sends a reset link to the given email (extends the SDD's auth flow). */
    public void forgotPassword(String email) throws ApiException, IOException, InterruptedException {
        postJson("/password/forgot", Map.of("email", email), false);
    }

    /** POST /api/password/reset — completes a reset using the token emailed to the user. */
    public void resetPassword(String resetToken, String newPassword) throws ApiException, IOException, InterruptedException {
        postJson("/password/reset", Map.of("token", resetToken, "password", newPassword), false);
    }

    public void logout() {
        SessionManager.getInstance().clear();
    }

    // ---------------------------------------------------------------
    // Dashboard aggregate
    // ---------------------------------------------------------------

    /** GET /api/dashboard/summary — everything the Dashboard screen needs in one call. */
    public DashboardSummary getDashboardSummary() throws ApiException, IOException, InterruptedException {
        JsonNode json = getJson("/dashboard/summary");
        return mapper.treeToValue(json, DashboardSummary.class);
    }

    // ---------------------------------------------------------------
    // Low-level helpers
    // ---------------------------------------------------------------

    private JsonNode postJson(String path, Object body, boolean authRequired) throws ApiException, IOException, InterruptedException {
        String payload = mapper.writeValueAsString(body);
        HttpRequest.Builder reqBuilder = HttpRequest.newBuilder()
                .uri(URI.create(BASE_URL + path))
                .header("Content-Type", "application/json")
                .header("Accept", "application/json")
                .POST(HttpRequest.BodyPublishers.ofString(payload));
        attachAuthIfPresent(reqBuilder, authRequired);
        HttpResponse<String> resp = http.send(reqBuilder.build(), HttpResponse.BodyHandlers.ofString());
        return parseOrThrow(resp);
    }

    private JsonNode getJson(String path) throws ApiException, IOException, InterruptedException {
        HttpRequest.Builder reqBuilder = HttpRequest.newBuilder()
                .uri(URI.create(BASE_URL + path))
                .header("Accept", "application/json")
                .GET();
        attachAuthIfPresent(reqBuilder, true);
        HttpResponse<String> resp = http.send(reqBuilder.build(), HttpResponse.BodyHandlers.ofString());
        return parseOrThrow(resp);
    }

    private void attachAuthIfPresent(HttpRequest.Builder builder, boolean required) throws ApiException {
        String token = SessionManager.getInstance().getJwtToken();
        if (token != null) {
            builder.header("Authorization", "Bearer " + token);
        } else if (required) {
            throw new ApiException(401, "Not authenticated — please log in again.");
        }
    }

    private JsonNode parseOrThrow(HttpResponse<String> resp) throws ApiException, IOException {
        JsonNode json = resp.body() == null || resp.body().isBlank()
                ? mapper.createObjectNode()
                : mapper.readTree(resp.body());
        if (resp.statusCode() >= 200 && resp.statusCode() < 300) {
            return json;
        }
        String message = json.has("message") ? json.get("message").asText() : "Request failed (" + resp.statusCode() + ")";
        throw new ApiException(resp.statusCode(), message);
    }
}
