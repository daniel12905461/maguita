import '../models/usuario.dart';
import 'api_service.dart';

class AutenticacionService {
  const AutenticacionService(this._api);

  final ApiService _api;

  Future<UsuarioAutenticado> registrar({
    required String nombre,
    required String correo,
    required String contrasena,
  }) async {
    final respuesta = await _api.post('/registrar', {
      'nombre': nombre,
      'correo': correo,
      'contrasena': contrasena,
      'contrasena_confirmation': contrasena,
    });
    return UsuarioAutenticado.fromJson(respuesta);
  }

  Future<UsuarioAutenticado> iniciarSesion({
    required String correo,
    required String contrasena,
  }) async {
    final respuesta = await _api.post('/iniciar-sesion', {
      'correo': correo,
      'contrasena': contrasena,
    });
    return UsuarioAutenticado.fromJson(respuesta);
  }

  Future<UsuarioAutenticado> yo() async {
    final respuesta = await _api.get('/me');
    return UsuarioAutenticado.fromJson({
      'token': _api.token ?? '',
      'usuario': respuesta,
    });
  }

  Future<void> cerrarSesion() async {
    await _api.post('/cerrar-sesion', {});
  }
}
