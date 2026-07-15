package com.smartforum.desktop.services;

/** Thrown by {@link ApiClient} when the Laravel Backend returns a non-2xx response. */
public class ApiException extends Exception {

    private final int statusCode;

    public ApiException(int statusCode, String message) {
        super(message);
        this.statusCode = statusCode;
    }

    public int getStatusCode() { return statusCode; }

    public boolean isUnauthorized() { return statusCode == 401; }
    public boolean isConflict() { return statusCode == 409; }
    public boolean isValidationError() { return statusCode == 422; }
    public boolean isNotFound() { return statusCode == 404; }
}
