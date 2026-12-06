import '../models/cliente.dart';
import 'api_service.dart';

class VentasService {
  const VentasService(this._api);

  final ApiService _api;

  Future<List<Cliente>> buscarClientes(String texto) async {
    final consulta = Uri.encodeComponent(texto.trim());
    final respuesta = await _api.get(
      '/clientes?buscar=$consulta&por_pagina=20',
    );
    return _api.listaDe(respuesta).map(Cliente.fromJson).toList();
  }

  Future<Cliente> registrarCliente({
    required String nombres,
    required String apellidoPaterno,
    required String apellidoMaterno,
    required String ci,
    String? celular,
    String? correo,
  }) async {
    final respuesta = await _api.post('/clientes', {
      'nombres': nombres,
      'apellido_paterno': apellidoPaterno,
      'apellido_materno': apellidoMaterno,
      'ci': ci,
      'celular': celular,
      'correo': correo,
    });
    final cliente = respuesta['cliente'];
    if (cliente is! Map) {
      throw StateError('La API no devolvió el cliente registrado.');
    }
    return Cliente.fromJson(Map<String, dynamic>.from(cliente));
  }

  Future<Map<String, dynamic>> confirmarVenta({
    required int clienteId,
    required String metodoPago,
    required double? montoRecibido,
    required List<Map<String, dynamic>> items,
  }) async {
    final respuesta = await _api.post('/ventas', {
      'cliente_id': clienteId,
      'metodo_pago': metodoPago,
      if (metodoPago == 'efectivo') 'monto_recibido': montoRecibido,
      'items': items,
    });
    final venta = respuesta['venta'];
    if (venta is! Map) {
      throw StateError('La API no devolvió la venta registrada.');
    }
    return Map<String, dynamic>.from(venta);
  }
}
