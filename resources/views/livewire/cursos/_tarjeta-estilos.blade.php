<style>
    .tt-lista { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 14px; }
    .tt-card { background: white; border-radius: 12px; box-shadow: 0 3px 14px rgba(25, 45, 75, .06); display: flex; flex-direction: column; overflow: hidden; transition: transform .15s, box-shadow .15s; }
    .tt-card:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(25, 45, 75, .10); }
    /* La portada siempre ocupa el mismo alto: la imagen se recorta (cover) en vez de estirar la tarjeta. */
    .tt-card .tt-portada { display: block; position: relative; aspect-ratio: 16 / 9; min-height: 0; overflow: hidden; background: linear-gradient(135deg, #174ea6, #3aa0d8); color: #fff; text-decoration: none; }
    .tt-card .tt-portada img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: block; }
    .tt-card .tt-portada .tt-sin { position: absolute; inset: 0; display: grid; place-items: center; padding: 0 14px; text-align: center; font-weight: 800; font-size: 16px; text-shadow: 0 2px 8px rgba(0,0,0,.25); }
    .tt-card .tt-etq { position: absolute; left: 10px; top: 10px; display: flex; gap: 6px; flex-wrap: wrap; }
    .tt-card .tt-tag { padding: 3px 8px; border-radius: 999px; font-size: 11.5px; font-weight: 700; background: rgba(255,255,255,.92); color: #1d5a86; }
    .tt-card .tt-tag.gratis { color: #166534; }
    .tt-card .tt-tag.pago { color: #4a5568; }
    .tt-card .tt-tag.lleno { background: #fdecea; color: #9b2c22; }
    .tt-card .tt-cuerpo { padding: 12px 14px 14px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
    .tt-card h3 { margin: 0; font-size: 15.5px; line-height: 1.3; }
    .tt-card h3 a { color: #172b4d; text-decoration: none; }
    .tt-card h3 a:hover { color: #174ea6; }
    .tt-card .tt-desc { color: #65738a; font-size: 13px; line-height: 1.45; margin: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .tt-card .tt-meta { color: #52657e; font-size: 12.5px; line-height: 1.55; }
    .tt-card .tt-tutor { display: flex; align-items: center; gap: 10px; padding-top: 10px; border-top: 1px solid #eef2f7; margin-top: auto; text-decoration: none; color: inherit; border-radius: 8px; }
    .tt-card .tt-tutor:hover strong { color: #174ea6; text-decoration: underline; }
    .tt-card .tt-avatar { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; background: #e7f2fb; color: #21618e; display: grid; place-items: center; font-weight: 800; font-size: 14px; flex: none; }
    .tt-card .tt-tutor strong { display: block; color: #172b4d; font-size: 14px; }
    .tt-card .tt-tutor small { color: #8492a6; font-size: 12.5px; }
    .tt-card .estrellas { color: #e0a100; letter-spacing: 1px; }
    /* (+) CU30 compatibilidad con el horario académico */
    .tt-card .tt-ajuste { align-self: flex-start; padding: 4px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 700; }
    .tt-card .tt-ajuste.si { background: #fff3c4; color: #6b4e00; }
    .tt-card .tt-ajuste.parcial { background: #fdecea; color: #9b2c22; }
    .tt-card .tt-motivo { align-self: flex-start; padding: 4px 10px; border-radius: 8px; font-size: 12.5px; font-weight: 600; background: #eef4ff; color: #1f3d6e; }
</style>
