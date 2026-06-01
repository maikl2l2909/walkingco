import React, {useState, useCallback, useEffect} from "react";
import {
  Autocomplete
} from "@shopify/polaris";

function Department({params, onChangeFilterParams, departments, onChangeParams, withoutTag}) {
  const filterName = 'Department Name';
  const deselectedOptions = departments;
  const [currentFilterName, setCurrentFilterName] = useState('');
  const [selectedOptions, setSelectedOptions] = useState([]);
  const [inputValue, setInputValue] = useState('');
  const [options, setOptions] = useState(deselectedOptions);
  const [placeholderName, setPlaceholderName] = useState(filterName);
  const [loading, setLoading] = useState(true);
  const [prevTag, setPrevTag] = useState('');
  
  const onFocus = () => {
    setInputValue('');
    if (params['tagId'] && !deselectedOptions.length || prevTag !== params['tagId']) {
      onChangeFilterParams({tagId: params['tagId'], filterName: 'department', withoutTag: withoutTag});
      setPrevTag(params['tagId']);
    }
  }
  
  const onBlur = () => {
    setInputValue(currentFilterName);
  }
  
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
  
  const updateSelection = useCallback(
    (selected) => {
      const departmentId = selected[0];
      onChangeParams({departmentId});
      setSelectedOptions(selected);
      options.find((option) => {
        if (option.value === departmentId) {
          setPlaceholderName(option.label);
          setCurrentFilterName(option.label);
          setInputValue(option.label);
        }
      });
    },
    [options],
  );
  
  const handleClearButtonClick = () => {
    onChangeParams({departmentId: null});
    setPlaceholderName(filterName);
    setCurrentFilterName('')
    setInputValue('');
  }
  
  useEffect(() => {
    if (deselectedOptions && deselectedOptions.length) {
      setOptions(deselectedOptions);
      const currentScrollTop = document.documentElement.scrollTop;
      setLoading(false);
      scroll(0, currentScrollTop + 1);
    }
    if (!params.departmentId) {
      setPlaceholderName(filterName)
    }
  }, [deselectedOptions, params]);
  
  const textFieldVendor = (
    <Autocomplete.TextField
      onChange={updateText}
      value={inputValue}
      onFocus={onFocus}
      onBlur={onBlur}
      placeholder={placeholderName}
      clearButton={true}
      onClearButtonClick={handleClearButtonClick}
    />
  );
  
  return (
    <Autocomplete
      options={options}
      selected={selectedOptions}
      onSelect={updateSelection}
      textField={textFieldVendor}
      loading={loading}
    />
  );
}

export default Department;