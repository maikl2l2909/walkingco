import React, {useCallback, useState} from "react";
import {
  Autocomplete,
  TextContainer,
  Stack,
  Tag
} from "@shopify/polaris";

function BrandsAutocompleteMultiple({brands, currentEvent, setCurrentEvent}) {
  
  const deselectedOptions = brands;
  // const deselectedOptions = Object.assign([], brands);
  // deselectedOptions.length = 30; // ?????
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
      let endIndex = resultOptions.length - 1;
      if (resultOptions.length === 0) {
        endIndex = 0;
      }
      setOptions(resultOptions);
    },
    [deselectedOptions],
  );
  
  const removeTag = useCallback(
    (tag) => () => {
      const options = [...selectedOptions];
      options.splice(options.indexOf(tag), 1);
      setSelectedOptions(options);
      setCurrentEvent(currentEvent => {
        return {
          ...currentEvent,
          vendor_id: options
        }
      });
      if (!options.length) {
        setCurrentEvent(currentEvent => {
          return {
            ...currentEvent,
            vendors: []
          }
        });
      };
    },
    [selectedOptions],
  );
  
  let tagsMarkup = '';
  if (currentEvent.id && !selectedOptions.length && currentEvent.vendors.length) {
    let selectedVendors = [];
    tagsMarkup = currentEvent.vendors.map((vendor) => {
      selectedVendors.push(vendor.id);
      return (
        <Tag key={vendor.id} onRemove={removeTag(vendor.id)}>
          {vendor.brand_name}
        </Tag>
      );
    });
    setSelectedOptions(selectedVendors);
  } else {
    tagsMarkup = selectedOptions.map((option) => {
      let tagLabel = '';
      options.find((brand) => {
        if (brand.value === option) {
          tagLabel = brand.label
        }
      });
      return (
        <Tag key={option} onRemove={removeTag(option)}>
          {tagLabel}
        </Tag>
      );
    });
  }

  const handleLoadMoreResults = () => {
    setOptions(brands.slice(0, options.length + 30));
  }
  
  const onSelect = (value) => {
    setCurrentEvent(currentEvent => {
      return {
        ...currentEvent,
        vendor_id: value
      }
    });
    setSelectedOptions(value)
  }
  
  const textField = (
    <Autocomplete.TextField
      onChange={updateText}
      label="Brands"
      value={inputValue}
      placeholder="Search"
    />
  );
  
  return (
    <div>
      <Autocomplete
        allowMultiple
        options={options}
        selected={selectedOptions}
        textField={textField}
        onSelect={onSelect}
        // onLoadMoreResults={handleLoadMoreResults}
      />
      <br/>
      <TextContainer>
        <Stack>{tagsMarkup}</Stack>
      </TextContainer>
    </div>
  );
}

export default BrandsAutocompleteMultiple;