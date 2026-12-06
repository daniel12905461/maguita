import 'producto.dart';
import 'unidad_venta.dart';

class CarritoItem {
  final Producto producto;
  final UnidadVenta unidad;
  int cantidad;

  CarritoItem({
    required this.producto,
    required this.unidad,
    this.cantidad = 1,
  });

  factory CarritoItem.fromJson(Map<String, dynamic> json) {
    return CarritoItem(
      producto: Producto.fromJson(
        Map<String, dynamic>.from(json['producto'] as Map),
      ),
      unidad: UnidadVenta.fromJson(
        Map<String, dynamic>.from(json['unidad'] as Map),
      ),
      cantidad: (json['cantidad'] as num?)?.toInt() ?? 1,
    );
  }

  Map<String, dynamic> toJson() => {
    'producto': producto.toJson(),
    'unidad': unidad.toJson(),
    'cantidad': cantidad,
  };

  String get clave => '${producto.id}:${unidad.unidadId}';

  double get subtotal => unidad.precioNum * cantidad;

  bool mismaUnidad(int productoId, int unidadId) =>
      producto.id == productoId && unidad.unidadId == unidadId;
}
