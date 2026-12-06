class UnidadVenta {
  final int id;
  final int unidadId;
  final String nombre;
  final String simbolo;
  final String tipo;
  final String factor;
  final String precio;
  final bool activo;

  const UnidadVenta({
    required this.id,
    required this.unidadId,
    required this.nombre,
    required this.simbolo,
    required this.tipo,
    required this.factor,
    required this.precio,
    this.activo = true,
  });

  factory UnidadVenta.fromJson(Map<String, dynamic> json) {
    final unidad = json['unidad'] is Map
        ? Map<String, dynamic>.from(json['unidad'] as Map)
        : json;

    return UnidadVenta(
      id: (json['id'] as num?)?.toInt() ?? 0,
      unidadId: (unidad['id'] as num?)?.toInt() ?? 0,
      nombre: (unidad['nombre'] ?? '').toString(),
      simbolo: (unidad['simbolo'] ?? '').toString(),
      tipo: (unidad['tipo'] ?? '').toString(),
      factor: (json['factor'] ?? '1').toString(),
      precio: (json['precio'] ?? '0').toString(),
      activo: json['activo'] as bool? ?? true,
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'unidadId': unidadId,
    'nombre': nombre,
    'simbolo': simbolo,
    'tipo': tipo,
    'factor': factor,
    'precio': precio,
    'activo': activo,
  };

  double get factorNum => double.tryParse(factor) ?? 1;

  double get precioNum => double.tryParse(precio) ?? 0;

  String get etiqueta => simbolo.isEmpty ? nombre : simbolo;
}
