import React, {useState, useCallback, useEffect} from "react";
import {
  Autocomplete
} from "@shopify/polaris";

function Vendor({params, onChangeFilterParams, vendors, onChangeParams, withoutTag}) {
  const filterName = 'Vendor';
  const deselectedOptions = vendors;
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
      onChangeFilterParams({tagId: params['tagId'], filterName: 'vendor', withoutTag: withoutTag});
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
      const vendorId = selected[0];
      onChangeParams({vendorId});
      setSelectedOptions(selected);
      options.find((option) => {
        if (option.value === vendorId) {
          setPlaceholderName(option.name);
          setCurrentFilterName(option.name);
          setInputValue(option.name);
        }
      });
    },
    [options],
  );
  
  const handleClearButtonClick = () => {
    onChangeParams({vendorId: null});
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
    
    if (!params.vendorId) {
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

export default Vendor;