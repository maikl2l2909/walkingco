import React, {useCallback, useState, useEffect} from 'react';
import * as PropTypes from 'prop-types';
import {Autocomplete, TextField} from '@shopify/polaris';

/**
 *
 * @param storeId
 * @param api
 * @param params
 * @param fields
 * @param conditions
 * @param onHandleChange
 * @returns {*}
 * @constructor
 */
const AutocompleteBuilder = ({storeId, api, params, fields, conditions, onHandleChange}) => {
    const [selectedOptions, setSelectedOptions] = useState([]);
    const [inputValue, setInputValue] = useState('');
    const [deselectedOptions, setDeselectedOptions] = useState([]);
    const [options, setOptions] = useState([]);
    const [useTextField, setUseTextField] = useState(true);
    const [queryOptions, setQueryOptions] = useState([]);

    /**
     *
     */
    useEffect(() => {
        if (storeId && fields.includes(params.field) && conditions.includes(params.condition)) {
            if (!queryOptions[params.field]) {
                api.get(`/api/autocomplete?store_id=${storeId}&field=${params.field}`,
                    (err, res) => {
                        if (!err) {
                            let options = [];
                            res.forEach(($item, $key) => {
                                options.push({
                                    value: $key + '',
                                    label: $item.trim(),
                                });
                            });
                            if (options.length) {
                                queryOptions[params.field] = options;
                                setQueryOptions(queryOptions);
                                refreshOptions(options);
                            }
                        }
                    });
            } else {
                refreshOptions(queryOptions[params.field]);
            }
        } else {
            setUseTextField(true);
        }
    }, [params.field, params.condition, storeId]);

    /**
     *
     * @param options
     */
    const refreshOptions = (options) => {
        setUseTextField(false);
        setDeselectedOptions(options);
        setOptions(options);
        setInputValue(params.value);
    };

    /**
     *
     */
    useEffect(() => {
        setQueryOptions([]);
    }, [storeId]);

    /**
     *
     * @type {(...args: any[]) => any}
     */
    const updateText = useCallback(
        (value) => {
            setInputValue(value);
            if (value === '') {
                setOptions(deselectedOptions);
                return;
            }
            const filterRegex = new RegExp(value, 'i');
            const resultOptions = deselectedOptions.filter((option) =>
                option.label.match(filterRegex),
            );
            setOptions(resultOptions);
        },
        [deselectedOptions],
    );

    /**
     *
     * @type {(...args: any[]) => any}
     */
    const updateSelection = useCallback((selected) => {
        const selectedValue = selected.map((selectedItem) => {
            const matchedOption = options.find((option) => {
                return option.value.match(selectedItem);
            });
            return matchedOption && matchedOption.label;
        });
        setSelectedOptions(selected[0]);
        setInputValue(selectedValue[0]);
        onHandleChange(selectedValue[0]);
    }, [options]);

    /**
     *
     */
    const textField = (
        <Autocomplete.TextField
            onChange={updateText}
            label=''
            value={inputValue}
        />
    );

    const getPlaceholder = () => {
        if (params.field === 'created_at' && params.condition === 'interval') {
            return 'number of days';
        } else if (params.field === 'created_at') {
            return 'YYYY-MM-DD';
        } else {
            return '';
        }
    };

    return (
        <div>
            {useTextField ? (
                <TextField
                    label=""
                    name="value"
                    placeholder={getPlaceholder()}
                    value={params.value}
                    onChange={(value) => onHandleChange(value)}
                />
            ) : (
                <Autocomplete
                    options={options}
                    selected={selectedOptions}
                    onSelect={updateSelection}
                    textField={textField}
                />
            )}
        </div>
    );
};

/**
 *
 * @type {{onHandleChange: Validator<NonNullable<(...args: any[]) => any>>, api: Validator<NonNullable<object>>, storeId: Requireable<number>, params: Validator<NonNullable<object>>, fields: Validator<NonNullable<object>>, conditions: Validator<NonNullable<object>>}}
 */
AutocompleteBuilder.propTypes = {
    storeId: PropTypes.number,
    api: PropTypes.object.isRequired,
    params: PropTypes.object.isRequired,
    fields: PropTypes.array.isRequired,
    conditions: PropTypes.array.isRequired,
    onHandleChange: PropTypes.func.isRequired
};

export default AutocompleteBuilder;
