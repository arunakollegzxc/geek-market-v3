<?php

return [
    'required' => 'Поле «:attribute» обязательно.',
    'string' => 'Поле «:attribute» должно содержать текст.',
    'array' => 'Поле «:attribute» должно быть списком.',
    'integer' => 'Поле «:attribute» должно быть целым числом.',
    'numeric' => 'Поле «:attribute» должно быть числом.',
    'boolean' => 'Недопустимое значение поля «:attribute».',
    'enum' => 'Выбрано недопустимое значение поля «:attribute».',
    'in' => 'Выбрано недопустимое значение поля «:attribute».',
    'exists' => 'Выбранная запись «:attribute» не существует.',
    'unique' => 'Такое значение поля «:attribute» уже существует.',
    'date_format' => 'Поле «:attribute» должно быть датой в формате :format.',
    'after_or_equal' => 'Дата «:attribute» должна быть не раньше :date.',
    'gte' => ['numeric' => 'Значение «:attribute» должно быть не меньше :value.'],
    'min' => ['numeric' => 'Поле «:attribute»: минимум :min.', 'string' => 'Поле «:attribute»: минимум :min символов.'],
    'max' => ['numeric' => 'Поле «:attribute»: максимум :max.', 'string' => 'Поле «:attribute»: максимум :max символов.'],
    'attributes' => ['login' => 'Логин', 'password' => 'Пароль', 'name' => 'Название', 'parent_id' => 'Родительская категория', 'category_id' => 'Категория', 'status' => 'Статус', 'original_status' => 'Исходный статус', 'reason' => 'Причина', 'price_from' => 'Цена от', 'price_to' => 'Цена до', 'date_from' => 'Дата с', 'date_to' => 'Дата по', 'sort' => 'Сортировка', 'direction' => 'Направление', 'paid' => 'Активные услуги', 'q' => 'Поиск', 'type' => 'Тип услуги'],
];
