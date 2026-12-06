class Categoria {
  final int id;
  final String nombre;
  final String? descripcion;
  final bool activo;

  const Categoria({
    required this.id,
    required this.nombre,
    this.descripcion,
    this.activo = true,
  });

  factory Categoria.fromJson(Map<String, dynamic> json) {
    return Categoria(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nombre: (json['nombre'] ?? '').toString(),
      descripcion: json['descripcion']?.toString(),
      activo: json['activo'] as bool? ?? true,
    );
  }
}
