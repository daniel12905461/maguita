import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

import '../models/carrito_item.dart';
import '../models/cliente.dart';

class SesionService {
  SesionService(this._preferencias);

  final SharedPreferences _preferencias;

  static Future<SesionService> create() async {
    return SesionService(await SharedPreferences.getInstance());
  }

  String? get token => _preferencias.getString('token');

  String? get nombreUsuario => _preferencias.getString('nombre_usuario');

  List<String> get roles => _preferencias.getStringList('roles') ?? [];

  List<String> get busquedasRecientes =>
      _preferencias.getStringList('busquedas_recientes') ?? [];

  List<CarritoItem> get carrito {
    final crudo = _preferencias.getString('carrito');
    if (crudo == null || crudo.isEmpty) return [];
    try {
      final lista = jsonDecode(crudo) as List<dynamic>;
      return lista
          .whereType<Map<dynamic, dynamic>>()
          .map((item) => CarritoItem.fromJson(Map<String, dynamic>.from(item)))
          .toList();
    } catch (_) {
      return [];
    }
  }

  Cliente? get cliente {
    final crudo = _preferencias.getString('cliente_seleccionado');
    if (crudo == null || crudo.isEmpty) return null;
    try {
      return Cliente.fromJson(
        Map<String, dynamic>.from(jsonDecode(crudo) as Map),
      );
    } catch (_) {
      return null;
    }
  }

  Future<void> guardarSesion({
    required String token,
    required String nombre,
    required List<String> roles,
  }) async {
    await Future.wait([
      _preferencias.setString('token', token),
      _preferencias.setString('nombre_usuario', nombre),
      _preferencias.setStringList('roles', roles),
    ]);
  }

  Future<void> limpiarSesion() async {
    await Future.wait([
      _preferencias.remove('token'),
      _preferencias.remove('nombre_usuario'),
      _preferencias.remove('roles'),
    ]);
  }

  Future<void> guardarBusquedas(List<String> busquedas) {
    return _preferencias.setStringList('busquedas_recientes', busquedas);
  }

  Future<void> guardarCarrito(List<CarritoItem> items) {
    final datos = items.map((item) => item.toJson()).toList();
    return _preferencias.setString('carrito', jsonEncode(datos));
  }

  Future<void> guardarCliente(Cliente? cliente) {
    if (cliente == null) {
      return _preferencias.remove('cliente_seleccionado');
    }
    return _preferencias.setString(
      'cliente_seleccionado',
      jsonEncode(cliente.toJson()),
    );
  }
}
