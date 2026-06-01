import React, {useState, useCallback} from "react";
import {
  Autocomplete
} from "@shopify/polaris";

function Product({productsName, onChangeParams}) {
  const deselectedOptions = productsName;
  const [selectedOptions, setSelectedOptions] = useState([]);
  const [inputValue, setInputValue] = useState('');
  const [options, setOptions] = useState(deselectedOptions);
  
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
      const productId = selected[0];
      onChangeParams({productId});
      setSelectedOptions(selected);
      setInputValue(productId);
      
    },
    [options],
  );
  
  const textFieldVendor = (
    <Autocomplete.TextField
      onChange={updateText}
      value={inputValue}
      placeholder="Product Name"
    />
  );
  
  return (
    <Autocomplete
      options={options}
      selected={selectedOptions}
      onSelect={updateSelection}
      textField={textFieldVendor}
    />
  );
}

export default Product;