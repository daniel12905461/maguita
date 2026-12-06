class UsuarioAutenticado {
  final String token;
  final int id;
  final String nombre;
  final String correo;
  final List<String> roles;

  const UsuarioAutenticado({
    required this.token,
    required this.id,
    required this.nombre,
    required this.correo,
    required this.roles,
  });

  factory UsuarioAutenticado.fromJson(Map<String, dynamic> json) {
    final usuario = json['usuario'] is Map
        ? Map<String, dynamic>.from(json['usuario'] as Map)
        : json;
    final roles = usuario['roles'];
    return UsuarioAutenticado(
      token: (json['token'] ?? '').toString(),
      id: (usuario['id'] as num?)?.toInt() ?? 0,
      nombre: (usuario['nombre'] ?? '').toString(),
      correo: (usuario['correo'] ?? '').toString(),
      roles: roles is List
          ? roles.map((rol) => rol.toString()).toList()
          : <String>[],
    );
  }
}
