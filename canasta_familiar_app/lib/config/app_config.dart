import 'package:flutter/foundation.dart';

/// Configuración central de la aplicación.
///
/// Las URLs del backend se pueden sobreescribir al compilar con `--dart-define`:
///
/// - `API_BASE_URL`        Fuerza una URL (gana sobre las demás).
/// - `API_BASE_URL_LOCAL`  URL usada en modo debug/profile.
/// - `API_BASE_URL_PUBLIC` URL usada en modo release.
///
/// Ejemplos:
///
/// ```sh
/// flutter run -d chrome \
///   --dart-define=API_BASE_URL_LOCAL=http://localhost:8000/api
///
/// flutter build web --release \
///   --dart-define=API_BASE_URL=http://68.211.178.7/api
/// ```
class AppConfig {
  const AppConfig._();

  static const String _baseExplicita = String.fromEnvironment('API_BASE_URL');
  static const String _localDefinida = String.fromEnvironment(
    'API_BASE_URL_LOCAL',
  );
  static const String _publicaDefinida = String.fromEnvironment(
    'API_BASE_URL_PUBLIC',
  );

  /// Backend local. Para el emulador de Android usar
  /// `--dart-define=API_BASE_URL_LOCAL=http://10.0.2.2:8000/api`.
  // static const String localPorDefecto = 'http://localhost:8000/api';
  static const String localPorDefecto = 'http://10.0.2.2:8000/api';

  /// Backend desplegado en la VM de Azure.
  static const String publicoPorDefecto = 'http://68.211.178.7/api';

  /// URL base activa del backend (sin barra final).
  static String get apiBaseUrl {
    final explicita = _limpiar(_baseExplicita);
    if (explicita.isNotEmpty) return explicita;

    if (kReleaseMode) {
      final publica = _limpiar(_publicaDefinida);
      return publica.isNotEmpty ? publica : publicoPorDefecto;
    }

    final local = _limpiar(_localDefinida);
    return local.isNotEmpty ? local : localPorDefecto;
  }

  /// Origen del backend (esquema + host + puerto), útil para recursos.
  static String get apiOrigen {
    final uri = Uri.parse(apiBaseUrl);
    return '${uri.scheme}://${uri.authority}';
  }

  /// Convierte una ruta relativa (por ejemplo `/storage/productos/x.jpg`)
  /// en una URL absoluta usando el origen del backend.
  static String urlAbsoluta(String ruta) {
    if (ruta.isEmpty) return ruta;
    final uri = Uri.tryParse(ruta);
    if (uri != null && uri.hasScheme) return ruta;
    final limpia = ruta.startsWith('/') ? ruta : '/$ruta';
    return '$apiOrigen$limpia';
  }

  static String _limpiar(String url) {
    var valor = url.trim();
    while (valor.endsWith('/')) {
      valor = valor.substring(0, valor.length - 1);
    }
    return valor;
  }
}
