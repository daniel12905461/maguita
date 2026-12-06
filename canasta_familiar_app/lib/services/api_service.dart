import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/app_config.dart';

class ApiException implements Exception {
  final String mensaje;
  final int? codigo;

  ApiException(this.mensaje, [this.codigo]);

  @override
  String toString() => mensaje;
}

class ApiService {
  ApiService({String? baseUrl, http.Client? client})
    : baseUrl = _normalizarBase(baseUrl ?? AppConfig.apiBaseUrl),
      _client = client ?? http.Client();

  final String baseUrl;
  final http.Client _client;
  String? token;

  Future<Map<String, dynamic>> get(String ruta) => _enviar('GET', ruta);

  Future<Map<String, dynamic>> post(String ruta, Map<String, dynamic> datos) =>
      _enviar('POST', ruta, datos: datos);

  Future<Map<String, dynamic>> patch(String ruta, Map<String, dynamic> datos) =>
      _enviar('PATCH', ruta, datos: datos);

  List<Map<String, dynamic>> listaDe(Map<String, dynamic> respuesta) {
    final datos = respuesta['data'];
    if (datos is! List) return [];
    return datos
        .whereType<Map<dynamic, dynamic>>()
        .map((item) => Map<String, dynamic>.from(item))
        .toList();
  }

  Future<Map<String, dynamic>> _enviar(
    String metodo,
    String ruta, {
    Map<String, dynamic>? datos,
  }) async {
    final encabezados = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };
    if (token != null && token!.isNotEmpty) {
      encabezados['Authorization'] = 'Bearer $token';
    }

    final rutaNormalizada = ruta.startsWith('/') ? ruta : '/$ruta';
    final uri = Uri.parse('$baseUrl$rutaNormalizada');
    final solicitud = http.Request(metodo, uri)
      ..headers.addAll(encabezados)
      ..body = datos == null ? '' : jsonEncode(datos);
    final respuestaStream = await _client
        .send(solicitud)
        .timeout(const Duration(seconds: 20));
    final respuesta = await http.Response.fromStream(respuestaStream);

    Map<String, dynamic> cuerpo;
    try {
      cuerpo = respuesta.body.isEmpty
          ? <String, dynamic>{}
          : jsonDecode(respuesta.body) as Map<String, dynamic>;
    } on FormatException {
      throw ApiException(
        'La API devolvió una respuesta inválida.',
        respuesta.statusCode,
      );
    }

    if (respuesta.statusCode >= 200 && respuesta.statusCode < 300) {
      return cuerpo;
    }

    throw ApiException(_extraerMensaje(cuerpo), respuesta.statusCode);
  }

  String _extraerMensaje(Map<String, dynamic> cuerpo) {
    final errores = cuerpo['errors'];
    if (errores is Map && errores.isNotEmpty) {
      final primero = errores.values.first;
      if (primero is List && primero.isNotEmpty) {
        return primero.first.toString();
      }
      return primero.toString();
    }

    final mensaje = cuerpo['mensaje'] ?? cuerpo['message'];
    if (mensaje != null) {
      return mensaje.toString();
    }

    return 'No se pudo completar la solicitud.';
  }

  static String _normalizarBase(String url) {
    var valor = url.trim();
    while (valor.endsWith('/')) {
      valor = valor.substring(0, valor.length - 1);
    }
    return valor;
  }
}
