import '../models/categoria.dart';
import '../models/producto.dart';
import 'api_service.dart';

class CatalogoService {
  const CatalogoService(this._api);

  final ApiService _api;

  Future<List<Producto>> productos() async {
    final respuesta = await _api.get('/productos?por_pagina=200');
    return _api.listaDe(respuesta).map(Producto.fromJson).toList();
  }

  Future<List<Categoria>> categorias() async {
    final respuesta = await _api.get('/categorias?por_pagina=100');
    return _api.listaDe(respuesta).map(Categoria.fromJson).toList();
  }
}
