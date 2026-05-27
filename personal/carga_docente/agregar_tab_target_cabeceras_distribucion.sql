ALTER TABLE cabeceras_distribucion
ADD tab_target VARCHAR(80) NULL AFTER grupo;

UPDATE cabeceras_distribucion
SET tab_target = CASE grupo
    WHEN 'CLASIFICACION_PROFESOR' THEN 'clasificacionProfesor'
    WHEN 'HORAS_LECTIVAS' THEN 'electivas'
    WHEN 'HORAS_NO_LECTIVAS' THEN 'noLectivas'
    WHEN 'HORAS_TECNICO_PEDAGOGICAS' THEN 'tecnicoPedagogicas'
    WHEN 'OTRAS_NO_DOCENTES' THEN 'otrasNoDocentes'
    WHEN 'TOTAL_HORAS' THEN 'totalHoras'
    ELSE tab_target
END
WHERE grupo IN (
    'CLASIFICACION_PROFESOR',
    'HORAS_LECTIVAS',
    'HORAS_NO_LECTIVAS',
    'HORAS_TECNICO_PEDAGOGICAS',
    'OTRAS_NO_DOCENTES',
    'TOTAL_HORAS'
);
