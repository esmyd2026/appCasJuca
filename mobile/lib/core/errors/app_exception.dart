/// A user-facing failure, already translated from whatever transport error
/// (HTTP status, timeout, malformed response) produced it.
class AppException implements Exception {
  const AppException(this.message, {this.fieldErrors = const {}});

  final String message;

  /// Validation errors keyed by field name, as returned by Laravel's 422 responses.
  final Map<String, List<String>> fieldErrors;

  @override
  String toString() => message;
}
