class Cliente {
  final int id;
  final String nombres;
  final String apellidoPaterno;
  final String? apellidoMaterno;
  final String? nombreCompletoApi;
  final String ci;
  final String? celular;
  final String? correo;
  final String? direccion;

  const Cliente({
    required this.id,
    required this.nombres,
    required this.apellidoPaterno,
    this.apellidoMaterno,
    this.nombreCompletoApi,
    required this.ci,
    this.celular,
    this.correo,
    this.direccion,
  });

  factory Cliente.fromJson(Map<String, dynamic> json) {
    return Cliente(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nombres: (json['nombres'] ?? '').toString(),
      apellidoPaterno: (json['apellido_paterno'] ?? '').toString(),
      apellidoMaterno: json['apellido_materno']?.toString(),
      nombreCompletoApi: json['nombre_completo']?.toString(),
      ci: (json['ci'] ?? '').toString(),
      celular: json['celular']?.toString(),
      correo: json['correo']?.toString(),
      direccion: json['direccion']?.toString(),
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'nombres': nombres,
    'apellido_paterno': apellidoPaterno,
    'apellido_materno': apellidoMaterno,
    'nombre_completo': nombreCompletoApi,
    'ci': ci,
    'celular': celular,
    'correo': correo,
    'direccion': direccion,
  };

  String get nombreCompleto {
    if (nombreCompletoApi != null && nombreCompletoApi!.isNotEmpty) {
      return nombreCompletoApi!;
    }
    return [
      nombres,
      apellidoPaterno,
      apellidoMaterno ?? '',
    ].where((valor) => valor.isNotEmpty).join(' ');
  }

  String get etiqueta => '$nombreCompleto - $ci';
}
