import 'categoria.dart';
import 'unidad_venta.dart';

class Producto {
  final int id;
  final String nombre;
  final String codigoProducto;
  final String? descripcion;
  final String imagen;
  final String? imagenUrl;
  final Categoria? categoria;
  final String estado;
  final String existencias;
  final String existenciasMinimas;
  final bool activo;
  final List<UnidadVenta> unidades;

  const Producto({
    required this.id,
    required this.nombre,
    required this.codigoProducto,
    this.descripcion,
    required this.imagen,
    this.imagenUrl,
    this.categoria,
    required this.estado,
    required this.existencias,
    required this.existenciasMinimas,
    this.activo = true,
    this.unidades = const [],
  });

  factory Producto.fromJson(Map<String, dynamic> json) {
    final categoriaJson = json['categoria'];
    final unidadesJson = json['unidades'];

    return Producto(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nombre: (json['nombre'] ?? '').toString(),
      codigoProducto: (json['codigo_producto'] ?? '').toString(),
      descripcion: json['descripcion']?.toString(),
      imagen: (json['imagen'] ?? '').toString(),
      imagenUrl: json['imagen_url']?.toString(),
      categoria: categoriaJson is Map
          ? Categoria.fromJson(Map<String, dynamic>.from(categoriaJson))
          : null,
      estado: (json['estado'] ?? 'disponible').toString(),
      existencias: (json['existencias'] ?? '0').toString(),
      existenciasMinimas: (json['existencias_minimas'] ?? '0').toString(),
      activo: json['activo'] as bool? ?? true,
      unidades: unidadesJson is List
          ? unidadesJson
                .whereType<Map<dynamic, dynamic>>()
                .map(
                  (item) =>
                      UnidadVenta.fromJson(Map<String, dynamic>.from(item)),
                )
                .toList()
          : const [],
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'nombre': nombre,
    'codigo_producto': codigoProducto,
    'descripcion': descripcion,
    'imagen': imagen,
    'imagen_url': imagenUrl,
    'categoria': categoria == null
        ? null
        : {
            'id': categoria!.id,
            'nombre': categoria!.nombre,
            'descripcion': categoria!.descripcion,
            'activo': categoria!.activo,
          },
    'estado': estado,
    'existencias': existencias,
    'existencias_minimas': existenciasMinimas,
    'activo': activo,
    'unidades': unidades.map((unidad) => unidad.toJson()).toList(),
  };

  bool get agotado =>
      estado == 'agotado' || (double.tryParse(existencias) ?? 0) <= 0;

  String get estadoTexto => agotado ? 'Agotado' : 'Disponible';

  UnidadVenta? get unidadPrincipal => unidades.isEmpty ? null : unidades.first;
}
